<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run()
    {
        Role::create([
            'name' => 'Admin',
            'permissions' => Permission::all(),
        ]);

        Role::create([
            'name' => 'Manager',
            'permissions' => [
                Permission::VIEW_DOCUMENTS->value,
                Permission::CREATE_DOCUMENTS->value,
            ],
        ]);

        Role::create([
            'name' => 'Employee',
            'permissions' => [
                Permission::VIEW_DOCUMENTS->value,
            ],
        ]);
    }
}
