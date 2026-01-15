<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run()
    {
        DB::table('users')->insert([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('admin'),
            'first_password' => Hash::make('admin'),
            'role_id' => 1,
            'sex' => 'male',
            'address' => 'Admin Address',
            'phone_number' => '1234567890',
        ]);
    }
}

