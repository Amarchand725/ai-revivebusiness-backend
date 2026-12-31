<?php

namespace App\Repositories\Eloquents;

use App\Support\DashboardDrilldown;
use App\Helpers\FileUploader;
use App\Http\Resources\TaskResource;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Repositories\Contracts\TaskRepositoryContract;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TaskRepository extends BaseRepository implements TaskRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Task $model)
    {
        parent::__construct($model, TaskResource::class);
    }

    /**
     * Get search callback for Task model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('title', 'like', "%{$search}%")
                    ->orWhere('priority', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('deadline', 'like', "%{$search}%");
        };
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model;
        $model->toFill($payload, ['assignees', 'observers']);
        $model->save();

        if($model){
            $model->logs()->create([
                'action' => 'created',
                'message' => 'Task is created',
                'meta' => json_encode($payload), // if column is JSON/text
            ]);
        }

        if($payload['save_as_template']){
            TaskTemplate::firstOrCreate([
                'title' => $payload['title'],
                'description' => $payload['description'],
                'priority' => $payload['priority'],
            ]);
        }

        $statusId = Status::where('model', 'TaskUser')->where('name', 'active')->value('id');
        if (!empty($payload['assignees'])) {
            $model->assignees()->syncWithoutDetaching(
                collect($payload['assignees'])->mapWithKeys(fn ($item) => [
                    $item['user_id'] => [
                        'role' => $item['role'],
                        'assigned_at' => now(),
                        'status_id' => $statusId,
                    ]
                ])->toArray()
            );

            // ✅ Notify each member after sync
            $members = $model->assignees; // Assuming relation: hasMany/belongsToMany
            if ($members && $members->count()) {
                foreach ($members as $member) {
                    $this->notifyTaskUser(
                        $model,
                        $member,
                        'Assigned a new task',
                        "You’ve been assigned new task '{$model->title}'."
                    );
                }
            }
        }

        if (!empty($payload['observers'])) {
            $model->observers()->syncWithoutDetaching(
                collect($payload['observers'])->mapWithKeys(fn ($item) => [
                    $item['user_id'] => [
                        'role' => $item['role'],
                        'assigned_at' => now(),
                        'status_id' => $statusId,
                    ]
                ])->toArray()
            );

            // ✅ Notify each member after sync
            $members = $model->observers; // Assuming relation: hasMany/belongsToMany
            if ($members && $members->count()) {
                foreach ($members as $member) {
                    $this->notifyTaskUser(
                        $model,
                        $member,
                        'Assigned a new task',
                        "You’ve been assigned new task for observing '{$model->title}'."
                    );
                }
            }
        }

        if (!empty($model->responsible_id)) {
            $member = $model->responsible;
            $taskTitle = $model->title??'N/A';
            $title = 'Assigned a task as responsible';
            $message = "You are responsible for this task '{$taskTitle}'.";
            $type = 'added_to_task';

            $link = rtrim(env('FULL_APP_URL'), '/') . '/tasks/' . $model->uuid;

            $model->notifyUser(
                $member,
                $title,
                $message,
                $link,
                $type,
                ['_deduplication_key' => 'task:'.$model->getKey().':'.sha1($title.':'.$member->getKey())]
            );

            // OneSignal push
            if ($member->onesignal_player_id) {
                sendOneSignal(
                    $member->onesignal_player_id,
                    $title,
                    $message,
                    $link,
                    'task:'.$model->getKey().':push:'.sha1($title.':'.$member->getKey())
                );
            }
        }
    
        return $this->resource && $isResource? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $previousResponsibleId = $model->responsible_id;
        $existingAssigneeIds = $model->assignees()->pluck('users.id')->all();
        $existingObserverIds = $model->observers()->pluck('users.id')->all();

        $model->toFill($payload, ['assignees', 'observers']);
        $model->save();

        if($model){
            $model->logs()->create([
                'action' => 'updated',
                'message' => 'Task is updated',
                'meta' => json_encode($payload), // if column is JSON/text
            ]);
        }

        $statusId = Status::where('model', 'TaskUser')->where('name', 'active')->value('id');
        if (!empty($payload['assignees'])) {
            $model->assignees()->sync(
                collect($payload['assignees'])->mapWithKeys(fn ($item) => [
                    $item['user_id'] => [
                        'role' => $item['role'],
                        'assigned_at' => now(),
                        'status_id' => $statusId,
                    ]
                ])->toArray()
            );

            // ✅ Notify each member after sync
            $newAssignees = collect($payload['assignees'])->pluck('user_id')->toArray();
            $addedUsers = array_diff($newAssignees, $existingAssigneeIds);
            // $members = $model->assignees; // Assuming relation: hasMany/belongsToMany
            $members = $model->assignees()->whereIn('users.id', $addedUsers)->get();
            if ($members && $members->count()) {
                foreach ($members as $member) {
                    $this->notifyTaskUser(
                        $model,
                        $member,
                        'Assigned a new task',
                        "You’ve been assigned new task '{$model->title}'."
                    );
                }
            }
        }

        if (!empty($payload['observers'])) {
            $model->observers()->sync(
                collect($payload['observers'])->mapWithKeys(fn ($item) => [
                    $item['user_id'] => [
                        'role' => $item['role'],
                        'assigned_at' => now(),
                        'status_id' => $statusId,
                    ]
                ])->toArray()
            );

            // ✅ Notify each member after sync
            $newObservers = collect($payload['observers'])->pluck('user_id')->toArray();
            $addedUsers = array_diff($newObservers, $existingObserverIds);
            // $members = $model->observers; // Assuming relation: hasMany/belongsToMany
            $members = $model->observers()->whereIn('users.id', $addedUsers)->get();
            
            if ($members && $members->count()) {
                foreach ($members as $member) {
                    $this->notifyTaskUser(
                        $model,
                        $member,
                        'Assigned a new task',
                        "You’ve been assigned new task for observing '{$model->title}'."
                    );
                }
            }
        }

        if (!empty($model->responsible_id) && (int) $model->responsible_id !== (int) $previousResponsibleId) {
            $member = $model->responsible;
            if ($member) {
                $taskTitle = $model->title ?? 'N/A';
                $title = 'Assigned a task as responsible';
                $message = "You are responsible for this task '{$taskTitle}'.";
                $type = 'added_to_task';
                $deduplicationKey = 'task:'.$model->getKey().':responsible:'.$member->getKey();
                $link = rtrim(env('FULL_APP_URL'), '/') . '/tasks/' . $model->uuid;

                $model->notifyUser($member, $title, $message, $link, $type, [
                    '_deduplication_key' => $deduplicationKey,
                ]);

                if ($member->onesignal_player_id) {
                    sendOneSignal(
                        $member->onesignal_player_id,
                        $title,
                        $message,
                        $link,
                        $deduplicationKey.':push'
                    );
                }
            }
        }
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    
    private function notifyTaskUser($model, $member, $title, $message)
    {
        $type = 'added_to_task';
        $deduplicationKey = 'task:'.$model->getKey().':'.sha1($title.':'.$member->getKey());
        $link = rtrim(env('FULL_APP_URL'), '/') . '/tasks/' . $model->uuid;

        $model->notifyUser($member, $title, $message, $link, $type, [
            '_deduplication_key' => $deduplicationKey,
        ]);

        if ($member->onesignal_player_id) {
            sendOneSignal(
                $member->onesignal_player_id,
                $title,
                $message,
                $link,
                $deduplicationKey.':push'
            );
        }
    }

    protected function applyCustomFilters($query): Builder
    {

        // $today = Carbon::today()->toDateString();

        // $query->leftJoin('statuses as s', 'tasks.status_id', '=', 's.id')
        //     ->orderByRaw("
        //         CASE
        //             WHEN tasks.deadline < ? THEN 1
        //             WHEN DATE(tasks.deadline) = ? THEN 2
        //             WHEN s.name = 'pending' THEN 3
        //             WHEN s.name = 'in_progress' THEN 4
        //             ELSE 5
        //         END
        //     ", [$today, $today])
        //     ->orderBy('tasks.deadline', 'asc')
        //     ->select('tasks.*');

        // if (DashboardDrilldown::active()) {
        //     DashboardDrilldown::tasks($query);
        // }

        return $query;
    }
}