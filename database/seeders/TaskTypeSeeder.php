<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\TaskType;
use Illuminate\Database\Seeder;

class TaskTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $status_Id = Status::where('model', 'TaskType')->where('name', 'Active')->value('id');
        $taskTypes = [    
            [
                'status_id' => $status_Id,
                'name' => 'Call',
                'color' => '#3B82F6', // blue
                'description' => 'reminder system',
            ],
            [
                'status_id' => $status_Id,
                'name' => 'Document',
                'color' => '#10B981', // green
                'description' => 'attachment required',
            ],
            [
                'status_id' => $status_Id,
                'name' => 'Payment',
                'color' => '#F59E0B', // warning (amber)
                'description' => 'invoice linked',
            ],
            [
                'status_id' => $status_Id,
                'name' => 'Follow-up',
                'color' => '#6B7280', // gray
                'description' => 'scheduled task',
            ],
        ];
        
        // Insert the services into the database
        foreach ($taskTypes as $taskType) {
            $model = TaskType::firstOrNew($taskType);
            $model->toFill($taskType);
            $model->save();
        }
    }
}
