<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            //Dba

            ['model' => 'Dba', 'name' => 'pending'],


            //User
            ['model' => 'User', 'name' => 'active'],
            ['model' => 'User', 'name' => 'de-active'],

            //Customer
            ['model' => 'Customer', 'name' => 'active'],
            ['model' => 'Customer', 'name' => 'de-active'],

            //Team
            ['model' => 'Team', 'name' => 'active'],
            ['model' => 'Team', 'name' => 'de-active'],

            //Lead
            ['model' => 'Lead', 'name' => 'Pending'],
            ['model' => 'Lead', 'name' => 'Pending from Client'],
            ['model' => 'Lead', 'name' => 'Pending from Federal'],
            ['model' => 'Lead', 'name' => 'Pending from Operations'],
            ['model' => 'Lead', 'name' => 'Pending from State'],
            ['model' => 'Lead', 'name' => 'In Process'],
            ['model' => 'Lead', 'name' => 'In Process (Our Side)'],
            ['model' => 'Lead', 'name' => 'In Process (Client Side)'],
            ['model' => 'Lead', 'name' => 'In Process (State Side)'],
            ['model' => 'Lead', 'name' => 'Follow up'],
            ['model' => 'Lead', 'name' => 'Paid'],

            //Meeting
            ['model' => 'Meeting', 'name' => 'Upcoming'],
            ['model' => 'Meeting', 'name' => 'Missed'],
            ['model' => 'Meeting', 'name' => 'Rescheduled'],
            ['model' => 'Meeting', 'name' => 'Completed'],

            //Issue
            ['model' => 'Issue', 'name' => 'Pending'],
            ['model' => 'Issue', 'name' => 'Solved'],
            ['model' => 'Issue', 'name' => 'Unsolved'],
            ['model' => 'Issue', 'name' => 'Unsolvable'],

            //Equipment
            ['model' => 'Equipment', 'name' => 'Activated'],
            ['model' => 'Equipment', 'name' => 'Not Activated'],
            ['model' => 'Equipment', 'name' => 'Pending'],
            ['model' => 'Equipment', 'name' => 'In Transit'],
            ['model' => 'Equipment', 'name' => 'Rejected'],
            ['model' => 'Equipment', 'name' => 'Returned'],
            ['model' => 'Equipment', 'name' => 'Delivered'],

            //E-Sign Template
            ['model' => 'ESignTemplate', 'name' => 'Active'],
            ['model' => 'ESignTemplate', 'name' => 'De-Active'],

            //Agent Assigned Number
            ['model' => 'AgentAssignedNumber', 'name' => 'Active'],
            ['model' => 'AgentAssignedNumber', 'name' => 'De-Active'],

            //Vendor
            ['model' => 'Vendor', 'name' => 'active'],
            ['model' => 'Vendor', 'name' => 'de-active'],

            //Call Record
            ['model' => 'CallRecord', 'name' => 'Active'],
            ['model' => 'CallRecord', 'name' => 'De-Active'],

            //Service category
            ['model' => 'ServiceCategory', 'name' => 'Active'],
            ['model' => 'ServiceCategory', 'name' => 'De-Active'],

            //Service
            ['model' => 'Service', 'name' => 'Active'],
            ['model' => 'Service', 'name' => 'De-Active'],

            //Lead Quiz
            ['model' => 'LeadQuiz', 'name' => 'Active'],
            ['model' => 'LeadQuiz', 'name' => 'De-Active'],

            //Company
            ['model' => 'Company', 'name' => 'Active'],
            ['model' => 'Company', 'name' => 'De-Active'],

            //Task Type
            ['model' => 'TaskType', 'name' => 'Active'],
            ['model' => 'TaskType', 'name' => 'De-Active'],

            //Task category
            ['model' => 'TaskCategory', 'name' => 'Active'],
            ['model' => 'TaskCategory', 'name' => 'De-Active'],

            //Task
            ['model' => 'Task', 'name' => 'pending'],
            ['model' => 'Task', 'name' => 'completed'],
            ['model' => 'Task', 'name' => 'closed'],
            ['model' => 'Task', 'name' => 'cancelled'],

            ['model' => 'Task', 'name' => 'Pending from Client'],
            ['model' => 'Task', 'name' => 'Pending from Federal'],
            ['model' => 'Task', 'name' => 'Pending from Operations'],
            ['model' => 'Task', 'name' => 'Pending from State'],
            ['model' => 'Task', 'name' => 'In Process'],
            ['model' => 'Task', 'name' => 'In Process (Our Side)'],
            ['model' => 'Task', 'name' => 'In Process (Client Side)'],
            ['model' => 'Task', 'name' => 'In Process (State Side)'],

            //Task User
            ['model' => 'TaskUser', 'name' => 'Active'],
            ['model' => 'TaskUser', 'name' => 'De-Active'],

            //Service Form
            ['model' => 'ServiceForm', 'name' => 'Active'],
            ['model' => 'ServiceForm', 'name' => 'De-Active'],

            //Service Plan
            ['model' => 'ServicePlan', 'name' => 'Active'],
            ['model' => 'ServicePlan', 'name' => 'De-Active'],
        ];

        foreach ($data as $item) {
            $status = Status::firstOrNew($item);
            $status->toFill($item);
            $status->save();
        }
    }
}
