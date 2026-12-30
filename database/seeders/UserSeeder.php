<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $status_id = Status::where("model", 'User')->where('name', 'active')->value('id');

        // ===== Create Admin =====
        $admin = User::firstOrNew([
            'email' => 'admin@inoviotech.com'
        ]);

        $admin->fill([
            'status_id' => $status_id,
            'name' => 'Admin User',
            'username' => 'admin_user',
            'gender' => 'M',
            'dob' => '1985-01-01',
            'phone' => '+923001112233',
            'password' => bcrypt('secret'),
            'remember_token' => Str::random(10),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $admin->save(); // ✅ REQUIRED

        $admin->assignRole('Admin');

        // ===== Agent Users =====
        $agents = [
            [
                'name' => 'Saad Qureshi', 
                'username' => 'saad_qureshi',
                'gender' => 'M',
                'email' => 'saad@revive-business.com', 
                'password' => 'x(E0DMrl>]K*',
            'role' => 'Admin'
            ],
            [
                'name' => 'Haris Mujtaba', 
                'username' => 'haris_mujtaba',
                'gender' => 'M',
                'email' => 'haris.mujtaba@revive-business.com', 
                'password' => 'IeA[(c|sO(6}',
                'role' => 'Sales Lead'
            ],
            [
                'name' => 'Muhammad Nouman', 
                'username' => 'muhammad_nouman',
                'gender' => 'M',
                'email' => 'noman.ashraf@revive-business.com', 
                'password' => 'C&NvN}!il6t>',
                'role' => 'Closer'
            ],
            [
                'name' => 'Jessica Rose', 
                'username' => 'jessica_rose',
                'gender' => 'F',
                'email' => 'jessica.rose@inoviotech.com', 
                'password' => 'lMMOiwkbV670',
                'role' => 'Closer'
            ],
            [
                'name' => 'Muhammad Aneeque', 
                'username' => 'muhammad_aneeque',
                'gender' => 'M',
                'email' => 'm.aneeque@revive-business.com', 
                'password' => 'lMMO<wkbV67@',
                'role' => 'Closer'
            ],
            [
                'name' => 'Sehar Nadeem', 
                'username' => 'sehar_nadeem',
                'gender' => 'F',
                'email' => 'sehar.nadeem@revive-business.com', 
                'password' => '[6Ar6-xRct.>',
                'role' => 'Closer'
            ],
            [
                'name' => 'Muneeb Uddin', 
                'username' => 'muneeb_uddin',
                'gender' => 'M',
                'email' => 'muneeb.uddin@revive-business.com', 
                'password' => 'pXmA+e9q2~):',
                'role' => 'Closer'
            ],
        ];

        foreach ($agents as $agentData) {
            $agent = User::firstOrNew([
                'email' => $agentData['email'],
            ]);

            $agent->fill([
                'status_id' => $status_id,
                'name' => trim($agentData['name']), // also fix space issue
                'username' => $agentData['username'],
                'gender' => $agentData['gender'],
                'dob' => now()->subYears(25)->format('Y-m-d'),
                'phone' => '+92' . rand(3000000000, 3499999999),
                'password' => bcrypt($agentData['password']),
                'remember_token' => Str::random(10),
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]);

            $agent->save(); // ✅ MUST

            $agent->assignRole($agentData['role']);
        }
    }
}