<?php

namespace App\Http\Requests;

use App\Models\Task;
use App\Rules\ValidateModelRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! Auth::check()) {
            return false;
        }

        if ($this->input('model_type') !== 'Task') {
            return true;
        }

        $taskId = $this->input('model_id');
        $task = Task::query()
            ->where('uuid', $taskId)
            ->when(is_numeric($taskId), fn ($query) => $query->orWhere('id', $taskId))
            ->first();

        return $task && $task->assignees()->whereKey(Auth::id())->exists();
    }

    public function rules(): array
    {
        $modelType = $this->input('model_type');
        $modelClass = config("attachments.models.{$modelType}");
        $model = $modelClass ? new $modelClass : null;
        $table = $model?->getTable();
        $column = Str::isUuid((string) $this->input('model_id')) ? 'uuid' : 'id';

        return [
            'from' => ['nullable', 'string'],
            'file' => [
                Rule::requiredIf(fn () => $this->input('from') !== 'customer' && $this->input('status') != 3),
                'nullable',
                'file',
                'mimes:jpg,jpeg,svg,webp,png,pdf,doc,docx,xls,xlsx,csv,mp3,wav,ogg,m4a,webm,mp4',
                
                
                'max:204800',
            ],
            'model_type' => [
                Rule::requiredIf(fn () => (int) $this->input('status') === 3),
                'nullable',
                'string',
                new ValidateModelRule(),
            ],
            'model_id' => array_filter([
                Rule::requiredIf(fn () => (int) $this->input('status') === 3),
                'nullable',
                $table ? 'exists:'.$table.','.$column : null,
            ]),
            'disk' => ['nullable', 'in:s3,nyc3,public'],
            'comment' => ['nullable', 'string'],
            'file_title' => ['nullable', 'string'],
            'status' => ['nullable', 'integer'],
        ];
    }
}
