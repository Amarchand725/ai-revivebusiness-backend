<?php

namespace App\Repositories\Eloquents;

use App\Support\DashboardDrilldown;
use App\Models\Dba;
use App\Models\Lead;
use App\Models\Status;
use App\Models\Meeting;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\LeadResource;
use App\Jobs\SendEmailJob;
use App\Models\Attachment;
use App\Models\Equipment;
use App\Models\User;
use App\Traits\HasCustomFilterTrait;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Contracts\LeadRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Helpers\Encrypt;

class LeadRepository extends BaseRepository implements LeadRepositoryContract
{
    use HasCustomFilterTrait;
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Lead $model)
    {
        parent::__construct($model, LeadResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload, [
            'assignees', 'status_id', 'dba', 'legal_information', 'merchant', 'bank_account', 'attachments'
        ]);
        $model->save();

        $logStatuses['model_id'] = $model->id;
        $logStatuses['status_id'] = $payload['status_id'];
        $logStatuses['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($logStatuses);
        $log->save();

        //Generating Shareable link
        $password = random_int(10000, 99999);
        // $payload['expires_at'] = now()->addDays(3);

        $shareableLinkContent = [
            'password' => Encrypt::encrypt($password)
        ];

        $shareableLink = $model->shareableLink()->firstOrNew();
        $shareableLink->toFill($shareableLinkContent);
        $shareableLink->save();

        //Assigning Lead to multi assignees
        $lead_assignees = collect($payload['assignees'])
            ->map(fn($user) => [
                'assignee_id' => is_array($user) ? $user['id'] : $user,
            ])
            ->toArray();

        $log->leadAssignees()->createMany($lead_assignees);

        //Assigning assignees to entity
        $model->assignees()->sync($payload['assignees']);

        // $salesLeadUser = $model->team?->salesLead?->first(); // safe navigation

        // $assignees = [];

        // if ($salesLeadUser) {
        //     $assignees[] = $salesLeadUser;
        // }

        $assigneeIds = $payload['assignees'] ?? [];

        // if ($salesLeadUser) {
        //     $assigneeIds[] = $salesLeadUser->id;
        // }

        $assignees = User::whereIn('id', array_unique($assigneeIds))->get();

        if (count($assignees)) {
            foreach ($assignees as $user) {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $model->uuid;
                $leadName = $model->name ?? 'N/A';

                $model->notifyUser(
                    $user,
                    'New Lead Assigned',
                    "New lead '{$leadName}' has been created and assigned for further processing.",
                    $link,
                    'lead_assigned'
                );

                // OneSignal push
                if ($user->onesignal_player_id) {
                    sendOneSignal(
                        $user->onesignal_player_id,
                        'New Lead Assigned',
                        "New lead '{$leadName}' has been created and assigned for further processing.",
                        $link
                    );
                }
            }
        }

        $payload['dba']['lead_id'] = $model->id;
        $payload['dba']['name'] = $model->dba_name ?? null;
        $payload['dba']['status_id'] = Status::where('model', 'Dba')->where('name', 'under-writing')->value('id') ?? null;

        if (!empty($payload['dba'])) {
            $dba = new Dba();
            $dba->toFill($payload['dba']);
            $dba->save();

            $dba->users()->attach(auth()->id());

            // ✅ MANUAL DBA Logs
            $logStatues['status_id'] = Status::where('model', 'Dba')->where('name', 'under-writing')->value('id') ?? null;
            $logStatues['assignee_id'] = $dba->user->id ?? null;
            $logStatues['model_id'] = $dba->id;
            $logStatues['model_type'] = $dba->getMorphClass();

            $log = $dba->statusLogs()->firstOrNew();
            $log->toFill($logStatues);
            $log->save();
        }

        if (!empty($payload['legal_information']) && isset($dba) && !empty($dba)) {
            $leg = $dba->legalInformation()->firstOrNew();
            $leg->toFill($payload['legal_information']);
            $leg->save();
        }

        if (!empty($payload['merchant']) && isset($dba) && !empty($dba)) {
            $merchant = $dba->merchant()->firstOrNew();
            $merchant->toFill($payload['merchant']);
            $merchant->save();
        }

        if (!empty($payload['bank_account']) && isset($dba) && !empty($dba)) {
            $bank = $dba->bankAccount()->firstOrNew();
            $bank->toFill($payload['bank_account']);
            $bank->save();
        }

        if (!empty($payload['equipment']) && isset($dba) && !empty($dba)) {
            foreach ($payload['equipment'] as &$equipment) {
                $ifNotFound = Equipment::where('dba_id', $dba->id)->first();
                if(empty($ifNotFound)){
                    do {
                        $trackingId = random_int(100000, 999999); // generates a 6-digit number
                    } while (Equipment::where('tracking_id', $trackingId)->exists());

                    $equipment['tracking_id'] = $trackingId;
                }

                $equipment['tracking_status_id'] = $equipment['tracking_status_id']
                    ?? Status::where('model', 'Equipment')
                        ->where('name', 'Pending')
                        ->value('id');

                $equipment['activation_status_id'] = $equipment['activation_status_id']
                    ?? Status::where('model', 'Equipment')
                        ->where('name', 'Not Activated')
                        ->value('id');
            }

            $this->syncHasMany($dba->equipments(), $payload['equipment'], Equipment::class);
        }

        if (!empty($payload['attachments']) && isset($dba) && !empty($dba)) {
            Attachment::whereIn('uuid', $payload['attachments'])
                ->update([
                    'model_id' => $model->id,
                    'model_type' => 'Lead',
                ]);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function syncHasMany($relation, $items, $relatedModelClass)
    {
        $processedIds = [];

        foreach ($items as $item) {
            $identifier = $item['id'] ?? $item['uuid'] ?? null;
            unset($item['id'], $item['uuid']);

            $relationModel = null;
            if ($identifier) {
                $lookup = Str::isUuid((string) $identifier) ? 'uuid' : 'id';
                $relationModel = $relation->where($lookup, $identifier)->first();
            }

            if ($relationModel) {
                $relationModel->fill($item);
                $relationModel->save();
            } else {
                $relationModel = $relation->create($item);
            }

            $processedIds[] = $relationModel->id;

            if ($relatedModelClass === Equipment::class && $relationModel->wasRecentlyCreated) {
                $relationModel->equipmentLogs()->create([
                    'author_id' => auth()->id(),
                    'equipment_id' => $relationModel->id,
                    'status_id' => Status::where('model', 'Equipment')->where('name', 'Pending')->value('id'),
                    'note' => null,
                ]);
            }
        }

        $relation->whereNotIn('id', $processedIds ?: [0])->delete();
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['assignee_id', 'status_id']);
        $model->save();

        if (array_key_exists('assignees', $payload)) {
            $model->assignees()->sync($payload['assignees']);
        }

        $logStatuses['status_id'] = $payload['status_id'];
        // $logStatues['assignee_id'] = $payload['assignee_id'];
        $logStatuses['model_id'] = $model->id;
        $logStatuses['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->make();
        $log->toFill($logStatuses);
        $log->save();

        //Assigning Lead to multi assignees
        if (!empty($payload['assignees'])) {
            $lead_assignees = collect($payload['assignees'])
                ->map(fn($user) => [
                    'assignee_id' => is_array($user) ? $user['id'] : $user,
                ])
                ->toArray();

            $log->leadAssignees()->createMany($lead_assignees);
        }

        // $model->assignees()->sync([$payload['assignee_id']]);

        // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
        $assignees = null;

        // if ($model->team) {
        //     $assignees = $model->team->lead()->get(); // use get() to get a collection
        // }
        if ($assignees && $assignees->count()) {
            foreach ($assignees as $user) {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $model->uuid;

                $leadName = $model->name ?? 'N/A';
                $model->notifyUser(
                    $user,
                    'New Lead Assigned',
                    "New lead '{$leadName}' has been updated and assigned for further processing.",
                    $link,
                    'lead_assigned'
                );

                // OneSignal push
                if ($user->onesignal_player_id) {
                    sendOneSignal(
                        $user->onesignal_player_id,
                        'New Lead Assigned',
                        "New lead '{$leadName}' has been created and assigned for further processing.",
                        $link
                    );
                }
            }
        }

        if (array_key_exists('dba', $payload) || array_key_exists('legal_information', $payload)
            || array_key_exists('merchant', $payload) || array_key_exists('bank_account', $payload)
            || array_key_exists('equipment', $payload)) {
            $dba = $model->dba()->firstOrNew(['lead_id' => $model->id]);
            $dba->toFill(array_merge($payload['dba'] ?? [], [
                'name' => $model->dba_name,
                'status_id' => $dba->status_id ?? Status::where('model', 'Dba')->where('name', 'under-writing')->value('id'),
            ]));
            $dba->save();

            foreach (['legal_information' => 'legalInformation', 'merchant' => 'merchant', 'bank_account' => 'bankAccount'] as $key => $relation) {
                if (array_key_exists($key, $payload)) {
                    $related = $dba->{$relation}()->firstOrNew();
                    $related->toFill($payload[$key]);
                    $related->save();
                }
            }

            if (array_key_exists('equipment', $payload)) {
                $this->syncHasMany($dba->equipments(), $payload['equipment'], Equipment::class);
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateStatus(Model $model, array $payload, bool $isResource = true)
    {
        $status = Status::find($payload['status_id']);
        $statusName = strtolower($status->name ?? '');

        $assigneeIds = $model->assignees()->pluck('users.id')->all();
        if (array_key_exists('assignees', $payload)) {
            $assigneeIds = collect($payload['assignees'])->map(
                fn ($assignee) => is_array($assignee) ? $assignee['id'] : $assignee
            )->filter()->unique()->values()->all();
        }
        $assignees = $assigneeIds;

        // 🟢 If status is "meeting"
        if ($statusName === 'meeting') {
            $serverTz = $payload['time_zone'] ?? config('app.timezone');

            // Convert payload to server timezone before comparing
            $payload['start_date_time'] = Carbon::parse($payload['start_date_time'])->setTimezone($serverTz);
            $payload['end_date_time'] = Carbon::parse($payload['end_date_time'])->setTimezone($serverTz);

            $conflict = Meeting::whereHas('attendees', function ($q) use ($assignees) {
                    $q->whereIn('user_id', $assignees);
                })
                ->where(function ($q) use ($payload) {
                    $q->where('start_date_time', '<', $payload['end_date_time'])
                    ->where('end_date_time', '>', $payload['start_date_time']);
                })
                ->exists();

            if ($conflict) {
                throw new \Exception('Attendee already has a meeting scheduled during this time.');
            }

            // 🗓️ 2. Create or update meeting for this lead
            $meetingPayload = $payload;
            $meetingPayload['status_id'] = Status::where('model', 'Meeting')
                ->where('name', 'Upcoming')
                ->value('id');
            $meeting = $model->meetings()->make();
            $meeting->toFill($meetingPayload, ['assignees']);
            $meeting->save();

            // 👥 3. Attach attendee(s) via pivot table in meeting_users
            $meeting->attendees()->syncWithoutDetaching($assignees);

            if ($meeting->attendees()->exists()) {
                DB::afterCommit(fn () => handleGoogleBooking($meeting, $payload));
            }

            $model->assignees()->syncWithoutDetaching($assigneeIds);

            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $assignees = $model->assignees; // belongsTo
            if ($assignees && $assignees->count()) {
                foreach ($assignees as $user) {
                    $link = rtrim(env('FULL_APP_URL'), '/') . '/meetings/' . $meeting->uuid;
                    $leadName = $model->name ?? 'N/A';
                    $model->notifyUser(
                        $user,
                        'Meeting Scheduled',
                        "Your meeting for '{$leadName}' lead has been scheduled.",
                        $link,
                        'meeting_scheduled'
                    );

                    // OneSignal push
                    if ($user->onesignal_player_id) {
                        sendOneSignal(
                            $user->onesignal_player_id,
                            'Meeting Scheduled',
                            "Your meeting for '{$leadName}' lead has been scheduled.",
                            $link
                        );
                    }
                }
            }
        }else{
            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $assignees = $model->assignees; // belongsTo
            if ($assignees && $assignees->count()) {
                foreach ($assignees as $user) {
                    $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $model->uuid;
                    $leadName = $model->name ?? 'N/A';
                    $model->notifyUser(
                        $user,
                        'Lead Status Updated',
                        "Assigned Lead '{$leadName}' status has been updated.",
                        $link,
                        'lead_status_updated'
                    );

                    // OneSignal push
                    if ($user->onesignal_player_id) {
                        sendOneSignal(
                            $user->onesignal_player_id,
                            'Lead Status Updated',
                            "Assigned Lead '{$leadName}' status has been updated.",
                            $link
                        );
                    }
                }
            }
        }

        $logStatuses['date'] = $payload['date'] ?? NULL;
        $logStatuses['description'] = $payload['description'];
        $logStatuses['status_id'] = $payload['status_id'];
        // $logStatuses['assignee_id'] = $assignee_id;
        $logStatuses['model_id'] = $model->id;
        $logStatuses['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->make();
        $log->toFill($logStatuses);
        $log->save();


        //Assigning Lead to multi assignees
        $lead_assignees = collect($assignees)
            ->map(fn($user) => [
                'assignee_id' => $user->id,
            ])
            ->toArray();

        $log->leadAssignees()->createMany($lead_assignees);

        if ($statusName === 'follow up' && !empty($payload['date'])) {
            $followupTime = Carbon::parse($payload['date']);
            $reminderTime = $followupTime->copy()->subHour();

            $delay = now()->diffInSeconds($reminderTime, false);

            if ($delay > 0) {
                // Get assigned users
                $assigneeIds = $model->assignees()->pluck('users.id');

                // Filter only users with "closer" role
                $closers = User::whereIn('id', $assigneeIds)
                                ->role('closer') // Spatie role
                                ->get();

                foreach ($closers as $user) {
                    $to = $user->email;
                    $subject = "Follow-up Reminder";
                    $view = 'emails.followup_reminder';
                    $data = [
                        'user' => $user,
                        'lead' => $model,
                        'followup' => $log
                    ];

                    SendEmailJob::dispatch(
                        $to,
                        $subject,
                        $view,
                        $data
                    )->delay($reminderTime);
                }
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Lead model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('dba_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhereHas('lastStatusLog.status', function ($modelQuery) use ($search) {
                    $modelQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('assignees', function ($modelQuery) use ($search) {
                    $modelQuery->where('name', 'like', "%{$search}%");
                });
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        $auth = Auth::user();
        $roles = $auth->getRoleNames()->toArray(); // ['Closer', 'Lead Gen', 'Sales Lead']

        // ----------------------------
        // STATUS FILTER (Dashboard redirect)
        // ----------------------------

        $status   = request('status');
        $with_dba   = request('with_dba') ?? 0;
        $dateFrom = request('date_from') ?? now()->startOfMonth()->toDateString();
        $dateTo   = request('date_to') ?? now()->endOfMonth()->toDateString();

        if (!empty($status)) {

            // overdue case
            if ($status === 'overdue') {

                $query->whereHas('lastStatusLog', function ($q) use ($dateFrom, $dateTo) {
                    $q->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->where('created_at', '<=', now()->subDays(14));
                })
                ->has('statusLogs', '=', 1);

            } else {

                // normal status filter
                $statusId = Status::where('model', 'Lead')->where('name', $status)->value('id');

                if ($statusId) {
                    $query->whereHas('lastStatusLog', function ($qr) use ($statusId, $with_dba, $dateFrom, $dateTo) {
                        $qr->where('status_id', $statusId)
                        ->whereBetween('created_at', [$dateFrom, $dateTo]);
                    });

                    // apply ONLY when needed
                    if ($status === 'Sale Generated' && $with_dba) {
                        $query->whereDoesntHave('dba');
                    }
                }
            }
        }

        // ----------------------------
        // PAYMENT FILTER
        // ----------------------------
        $paymentStatus = request('payment_status');

        if (!empty($paymentStatus)) {

            // PAID LEADS
            if ($paymentStatus === 'paid') {

                $query->whereHas('invoices.hasPayments', function ($q) {
                    $q->where('status', 'paid');
                });
            }

            // UNPAID LEADS
            if ($paymentStatus === 'unpaid') {

                $query->whereDoesntHave('invoices.hasPayments', function ($q) {
                    $q->where('status', 'paid');
                });
            }
        }

        // ----------------------------
        // ROLE-BASED LEAD FILTERING
        // ----------------------------

        // A dashboard card drill-down brings its own scope (the same leads the
        // card counted), so the role filters below must not narrow it further.
        $drilldown = DashboardDrilldown::active() && DashboardDrilldown::leads($query);

        if (!$drilldown && !$auth->hasFullAccess()) {
            if (in_array('Closer', $roles)) {

                // Leads assigned to this closer
                $query->whereHas('assignees', function($q) use ($auth) {
                    $q->where('users.id', $auth->id);
                })
                ->whereHas('lastStatusLog', function($q){
                    $q->whereNotIn(
                        'status_id',
                        Status::query()->select('id')->where('name', 'Declined')
                    );
                });

            } elseif (in_array('Sales', $roles) || in_array('Lead Gen', $roles)) {

                // Leads created by this user
                $query->where('author_id', $auth->id);

            } elseif (in_array('Sales lead', $roles)) {

                // Resolve IDs only; loading full teams and member models here
                // added avoidable queries and memory use to every lead listing.
                $teamIds = $auth->teams()->pluck('teams.id');
                $teamMemberIds = DB::table('team_user')
                    ->whereIn('team_id', $teamIds)
                    ->pluck('user_id')
                    ->push($auth->id)
                    ->unique();

                $query->whereIn('author_id', $teamMemberIds);

            }else{
                $teamIds = $auth->teams()->pluck('teams.id');
                $userIds = DB::table('team_user')
                    ->whereIn('team_id', $teamIds)
                    ->pluck('user_id')
                    ->push($auth->id)
                    ->unique()
                    ->values();
                /**
                 * Leads ownership is tracked via statusLogs.assignee_id
                 */

                /**
                 * Leads ownership is now tracked via entity_relationships table
                 * Assume your Lead model has a relationship:
                 * public function assignees() {
                 *     return $this->belongsToMany(User::class, 'entity_relationships', 'entity_id', 'related_id')
                 *                 ->wherePivot('entity_type', 'lead')
                 *                 ->wherePivot('relation', 'assignee');
                 * }
                 */

                $query->whereHas('assignees', function ($q) use ($userIds) {
                    $q->whereIn('id', $userIds);
                });
            }
        }

        // ----------------------------
        // EXISTING NO-ACTIVITY FILTER
        // ----------------------------
        $noActivitySinceDays = request('no_activity_since_days');
        if ($noActivitySinceDays && is_numeric($noActivitySinceDays)) {
            $days = (int) $noActivitySinceDays;
            $cutoff = now()->subDays($days);

            // "No activity since N days" = the latest status log is older than the cutoff.
            // Leads that never got a log are stale too, so fall back to the lead's own updated_at.
            $query->where(function ($q) use ($cutoff) {
                $q->whereHas('lastStatusLog', function ($logQuery) use ($cutoff) {
                    $logQuery->where('created_at', '<=', $cutoff);
                })->orWhere(function ($noLogQuery) use ($cutoff) {
                    $noLogQuery->whereDoesntHave('statusLogs')
                        ->where('leads.updated_at', '<=', $cutoff);
                });
            });
        }

        // ----------------------------
        // STATUS FILTER (optional additional)
        // ----------------------------
        $status_id = request('status_id');
        if(isset($status_id) && !empty($status_id)){
            $statusId = Status::where('uuid', $status_id)->value('id');
            $query->whereHas('lastStatusLog', function($qr) use ($statusId){
                $qr->where('status_id', $statusId);
            });
        }

        return $query;
    }
}
