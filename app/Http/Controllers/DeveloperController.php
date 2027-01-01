<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LogEntityStatus;
use App\Models\PaymentAllocation;
use App\Models\Invoice;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Exports\UsersCredentialsExport;
use App\Helpers\PaymentHelper;
use App\Jobs\SendUserCredentialsJob;
use App\Models\Brand;
use App\Models\Company;
use App\Models\Order;
use App\Models\PaymentType;
use Maatwebsite\Excel\Facades\Excel;

class DeveloperController extends Controller
{
    public function getUsers(){
        $oldUserEmails = [
            'maheen@inoviotech.com',
            'rahma.arshad@inoviotech.com',
            'hanzala@inoviotech.com',
            'moosa.butt@inoviotech.com',
            'areesha@inoviotech.com',
            'saad.taufiq@inoviotech.com',
            'maaz.ahmed1@inoviotech.com',
            'muhammad.abdullah@inoviotech.com',
            'umer@inoviotech.com',
            'myra@inoviotech.com'

        ];
        $oldUsers = DB::connection('mysql_old')
            ->table('users')
            ->leftJoin('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
            ->leftJoin('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->select(
                'users.id',
                'users.name',
                'users.email',
            )
            ->get();

        return $oldUsers;
    }
    public function insertingData(){
        /* Getting data from central database and inserting current database
        set old & new database in .env & database.php

        # Old database .env
        DB_OLD_CONNECTION=mysql_old
        DB_OLD_HOST=127.0.0.1
        DB_OLD_DATABASE=live_db_revivepay
        DB_OLD_USERNAME=root
        DB_OLD_PASSWORD=

        #current database .env
        DB_CONNECTION=mysql
        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_DATABASE=fresh_db_revive_pay
        DB_USERNAME=root
        DB_PASSWORD=

        #database.php
        'mysql_old' => [
            'driver' => 'mysql',
            'host' => env('DB_OLD_HOST', '127.0.0.1'),
            'database' => env('DB_OLD_DATABASE'),
            'username' => env('DB_OLD_USERNAME'),
            'password' => env('DB_OLD_PASSWORD'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ],
        */

        return 'Set old & new database name, user & password in .env & database.php';

        try {
            $agentEmails = [
                'maheen@inoviotech.com',
                'rahma.arshad@inoviotech.com',
                'hanzala@inoviotech.com',
                'moosa.butt@inoviotech.com',
                'areesha@inoviotech.com',
                'saad.taufiq@inoviotech.com',
                'maaz.ahmed1@inoviotech.com',
                'muhammad.abdullah@inoviotech.com',
                'umer@inoviotech.com',
                'myra@inoviotech.com'
            ];

            // $oldUsers = DB::connection('mysql_old')
            // ->table('users')
            // ->whereIn('email', $agentEmails)
            // ->get();

            // $role = Role::query();
            // $agentIds = [];
            // foreach ($oldUsers as $oldUser) {
            //     $o_user = User::where('email', $oldUser->email)->first();
            //     if(empty($o_user)){
            //         $newUser = User::create([
            //             'status_id' => Status::where('model', 'User')->where('name', 'active')->value('id'),
            //             'username' => $oldUser->name,
            //             'name' => $oldUser->name,
            //             'gender' => $oldUser->gender,
            //             'dob' => $oldUser->dob,
            //             'phone' => $oldUser->phone,
            //             'email' => $oldUser->email,
            //             'email_verified_at' => $oldUser->email_verified_at,
            //             'phone_verified_at' => $oldUser->phone_verified_at,
            //             'remember_token' => $oldUser->remember_token,
            //             'password' => $oldUser->password,
            //             'created_at' => $oldUser->created_at,
            //             'updated_at' => $oldUser->updated_at,
            //         ]);

            //         if($newUser){
            //             if($newUser->name=='Maaz'){
            //                 $role = $role->where('name', 'Closer')->first();
            //             }elseif($newUser->email=='saad.taufiq@inoviotech.com'){
            //                 $role = $role->where('name', 'Sales Lead')->first();
            //             }else{
            //                 $role = $role->where('name', 'Lead Gen')->first();
            //             }
            //             $newUser->syncRoles([$role->id]);
            //         }

            //         $agentIds[] = $newUser->id;
            //     }
            // }

            $agentIds = DB::connection('mysql_old')
            ->table('users')
            ->whereIn('email', $agentEmails)
            ->pluck('id');

            $oldLeads = DB::connection('mysql_old')
            ->table('leads')
            ->whereIn('author_id', $agentIds)
            ->get();

            $counter = 0;
            $assignees[] =  8;

            foreach ($oldLeads as $oldLead) {
                $oldUser = DB::connection('mysql_old')
                            ->table('users')
                            ->where('id', $oldLead->author_id)
                            ->first();

                $userNewRecord = User::where('email', $oldUser->email)->first();
                $lead = Lead::where('author_id', $userNewRecord->id)
                                ->where('email', $oldLead->email)
                                ->where('dba_name', $oldLead->dba_name)
                                ->where('name', $oldLead->name)
                                ->where('phone', $oldLead->phone)
                                ->first();

                if(empty($lead)){
                    $newLead = Lead::create([
                        'author_id' => $userNewRecord->id,

                        'source_id' => $oldLead->source_id,
                        'brand_id' => $oldLead->brand_id,
                        'dba_name' => $oldLead->dba_name,
                        'name' => $oldLead->name,
                        'email' => $oldLead->email,
                        'phone' => $oldLead->phone,
                        'address' => $oldLead->address,
                        'description' => $oldLead->description,
                        'created_at' => $oldLead->created_at,
                        'updated_at' => $oldLead->updated_at,
                    ]);

                    $newLead->author_id = $userNewRecord->id;
                    $newLead->save();
                    $logStatuses['status_id'] = Status::where('model', 'Lead')->where('name', 'In Process')->value('id');
                    $logStatuses['model_id'] = $newLead->id;
                    $logStatuses['model_type'] = $newLead->getMorphClass();

                    $log = $newLead->statusLogs()->firstOrNew();
                    $log->toFill($logStatuses);
                    $log->save();

                    $log->author_id = $userNewRecord->id;
                    $log->save();

                    // $oldAssignees = DB::connection('mysql_old')
                    //             ->table('entity_relationships')
                    //             ->where('model_type', 'Lead')
                    //             ->where('model_id', $oldLead->id)
                    //             ->pluck('user_id');

                    // $newUserAssigneesEmails = DB::connection('mysql_old')
                    //             ->table('users')
                    //             ->whereIn('id', $oldAssignees)
                    //             ->pluck('email');

                    // $newUserRecordIds = User::whereIn('email', $newUserAssigneesEmails)->pluck('id');

                    $newLead->assignees()->sync($assignees);

                    //Assigning Lead to multi assignees
                    $lead_assignees = collect($assignees)
                        ->map(fn($user) => [
                            'assignee_id' => is_array($user) ? $user['id'] : $user,
                        ])
                        ->toArray();

                    $log->leadAssignees()->createMany($lead_assignees);

                    $counter++;
                }
            }

            // Log::info('Data inserted successfully.');
            return 'Total '.$counter.' leads inserted successfully.';
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function deletingData(){
        /* Deleting records from old database current database
        set old & new database in .env & database.php

        # Old database .env
        DB_OLD_CONNECTION=mysql_old
        DB_OLD_HOST=127.0.0.1
        DB_OLD_DATABASE=live_db_revivepay
        DB_OLD_USERNAME=root
        DB_OLD_PASSWORD=

        #current database .env
        DB_CONNECTION=mysql
        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_DATABASE=fresh_db_revive_pay
        DB_USERNAME=root
        DB_PASSWORD=

        #database.php
        'mysql_old' => [
            'driver' => 'mysql',
            'host' => env('DB_OLD_HOST', '127.0.0.1'),
            'database' => env('DB_OLD_DATABASE'),
            'username' => env('DB_OLD_USERNAME'),
            'password' => env('DB_OLD_PASSWORD'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ],
        */

        return 'Set old & new database name, user & password in .env & database.php';

        DB::connection('mysql_old')->beginTransaction();

        try {
            $agentIds = [21, 22, 23, 24, 25, 26];

            // 1️⃣ Get leads of these agents
            $oldLeads = DB::connection('mysql_old')
                ->table('leads')
                ->whereIn('author_id', $agentIds)
                ->pluck('id');

            // 2️⃣ Delete assignees from entity_relationships
            DB::connection('mysql_old')
                ->table('entity_relationships')
                ->where('model_type', 'Lead')
                ->whereIn('model_id', $oldLeads)
                ->delete();

            // 3️⃣ Delete lead status logs if any
            DB::connection('mysql_old')
                ->table('log_entity_statuses')
                ->where('model_type', 'Lead')
                ->whereIn('model_id', $oldLeads)
                ->delete();

            // 4️⃣ Delete leads
            DB::connection('mysql_old')
                ->table('leads')
                ->whereIn('id', $oldLeads)
                ->delete();

            DB::connection('mysql_old')
                ->table('users')
                ->whereIn('id', $agentIds)
                ->update([
                    'deleted_at' => now()
                ]);

            DB::connection('mysql_old')->commit();

            Log::info('Data deleted successfully.');
            return 'Data deleted successfully.';
        } catch (\Exception $e) {
            DB::connection('mysql_old')->rollBack();
            throw $e;
        }
    }

    public function updateCreatedAt(){
        $leads = Lead::get(['id', 'name', 'created_at']);
        $counter = 1;
        foreach($leads as $lead){
            $up = LogEntityStatus::where("model_id", $lead->id)
                            ->where('model_type', 'Lead')
                            ->where('status_id', 14)
                            ->update(['created_at'=>$lead->created_at]);
            if($up){
                $counter++;
            }
        }

        return 'Successfully updated total '.$counter.' records updated';
    }

    public function sendEmails(){
        $exceptUsers = ['admin@inoviotech.com', 'raees@inoviotech.com', 'abdullah.makki@synexiotechnologies.com', 'muhammad.hani@synexiotechnologies.com', 'farzan.raza@synexiotechnologies.com'];
        $users = User::whereNotIn('email', $exceptUsers)->get();

        // $users = User::where('email', 'amarchand@inoviotech.com')->get();

        $delay = 0;
        $excelData = [];
        foreach($users as $model){
            $randomPassword = Str::random(5);
            $model->password = Hash::make($randomPassword);
            $model->save();

            // store for excel
            $excelData[] = [
                'name' => $model->name,
                'email' => $model->email,
                'password' => $randomPassword,
            ];

            try {
                SendUserCredentialsJob::dispatch($model, $randomPassword)
                    ->delay(now()->addSeconds($delay));

                Log::info('Queued email for: '.$model->email);

                $delay += 2; // stagger jobs

            } catch (\Throwable $e) {
                Log::error('Queue dispatch failed: '.$e->getMessage());
            }
        }

        // generate excel file
        Excel::store(
            new UsersCredentialsExport($excelData),
            'users_credentials.xlsx',
            'local'
        );


        return 'email sent successfully';
    }

    public function emailDemo(){
        //Customer welcome email template
        $model = User::first();
        $company = Company::where('name', config('app.company'))->first();
        $model['email'] = 'test-yya4993w5@srv1.mail-tester.com';

        // // Mail::to($model->email)
        // //     ->queue(new CustomerWelcomeEmail($model, $company));
        // //     Log::info("Customer welcome email sent to {$model->email}");

        $user = $model;

        return view('emails.user.customer-welcome', compact('user'));
        //Customer welcome email template

        // Customer credentials email template
        // $model = User::first();
        // $password = Str::random(5);
        // $portalUrl = 'https://front.revivepay.com/';
        // // Mail::to($model->email)
        // //     ->queue(new UserPortalCredentialsMail($model, $password));
        // //     Log::info("Customer credentials sent to {$model->email}");

        //     $user = $model;

        // return view('emails.user.portal-credentials', compact('user', 'portalUrl', 'password'));

        //Invoice Demo
        $data = array(
            'name' => "lead name",
            'phonenumber' => '2343423432',
            'address' => 'request address',
            'id' => 345345,
            'description' => 'lorem ipsum description',
            'amount' => 500,
            'brand' => 'brand name',
            'currency' => '$',
            'payment_account' => 'Test Accoutn',
            'email' => 'invoice@mail.com',
        );


        // $payments = PaymentAllocation::where('invoice_id', 96)->get();
        $invoice = Invoice::where('id', 96)->first();
        $paidAmount = 500;
        return view('emails.invoice-payment', compact('data', 'invoice', 'paidAmount'));
    }


    public function custom_invoice_generate()
    {
        $updated = 0;

        DB::transaction(function () use (&$updated) {
            Invoice::whereNull('custom_invoice_id')
                ->orWhere('custom_invoice_id', '')
                ->chunkById(100, function ($invoices) use (&$updated) {
                    foreach ($invoices as $invoice) {
                        do {
                            $customInvoiceId = random_int(100000, 999999);
                        } while (
                            Invoice::where('custom_invoice_id', $customInvoiceId)->exists()
                        );

                        $invoice->update([
                            'custom_invoice_id' => $customInvoiceId,
                        ]);

                        $updated++;
                    }
                });
        });

        return response()->json([
            'success' => true,
            'message' => 'Custom invoice IDs generated successfully.',
            'updated_invoices' => $updated,
        ]);
    }

    public function generateOrderNumber(){
        $orders = Order::get();
        foreach($orders as $order){
            do {
                $orderNumber = (string) random_int(100000, 999999);
            } while (
                Order::where('order_number', $orderNumber)->exists()
            );

            $order->update([
                'order_number' => $orderNumber,
            ]);
        }

        return 'order updated successfully';
    }
}
