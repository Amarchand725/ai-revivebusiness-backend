<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\TaskCategory;
use Illuminate\Database\Seeder;

class TaskCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $status_Id = Status::where('model', 'TaskType')->where('name', 'Active')->value('id');
        $taskCategories = [    
            [
                'status_id' => $status_Id,
                'name' => 'leads',
                'description' => 'leads description',
            ],
            [
                'status_id' => $status_Id,
                'name' => 'services',
                'description' => 'services description',
            ],
            [
                'status_id' => $status_Id,
                'name' => 'payments',
                'description' => 'payments description',
            ],
            [
                'status_id' => $status_Id,
                'name' => 'tasks',
                'description' => 'tasks description',
            ],
        ];
        
        // Insert the services into the database
        foreach ($taskCategories as $taskCategory) {
            $model = TaskCategory::firstOrNew($taskCategory);
            $model->toFill($taskCategory);
            $model->save();
        }
    }
}
