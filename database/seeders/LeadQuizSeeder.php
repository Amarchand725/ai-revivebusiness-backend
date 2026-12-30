<?php

namespace Database\Seeders;

use App\Models\LeadQuiz;
use App\Models\Status;
use Illuminate\Database\Seeder;

class LeadQuizSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $status_Id = Status::where('model', 'LeadQuiz')->where('name', 'Active')->value('id');
        $leadQuizzes = [    
            [
                'status_id' => $status_Id,
                'question'=>'Do you already have a business name in mind?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'Do you need help getting your ein (tax id)?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'How soon do you want to get your llc up and running?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'What is the best time to contact you?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'what type of tax filing do you need help with?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'how involved would you like us to be in the filing process?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'what’s your biggest concern about tax filing?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'have you filed your taxes for this year?',
            ],
            [
                'status_id' => $status_Id,
                'question'=>'when is the best time to contact you?',
            ],
        ];

        // Insert the services into the database
        foreach ($leadQuizzes as $leadQuiz) {
            $model = LeadQuiz::firstOrNew($leadQuiz);

            $model->toFill($leadQuiz);
            $model->save();
        }
    }
}
