<?php

namespace Database\Seeders;

use App\Models\Settings;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Utility;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Role;

class UsersTableSeeder extends Seeder
{
    public function run()
    {
        $admin = User::where('type', User::ROLE_SUPER_ADMIN)->first();
        $studioId = Studio::query()->orderBy('id')->value('id');
        $tenantId = Tenant::query()->orderBy('id')->value('id');
        $agent = User::where('type', User::ROLE_STUDIO_ADMIN)->first();
        if (empty($agent)) {
            $agent = new User();
            $agent->name = 'Studio Admin';
            $agent->email  = 'studioadmin@example.com';
            $agent->password = Hash::make(1234);
            $agent->avatar =  'uploads/users-avatar/avatar.png';
            $agent->parent = $admin->id;
            $agent->type = User::ROLE_STUDIO_ADMIN;
            $agent->is_enable_login  = 1;
            $agent->lang =  'en';
            $agent->created_by =  $admin->id;
            $agent->studio_id = $studioId;
            $agent->tenant_id = $tenantId;
            $agent->save();

            $agentRole = Role::where('name', User::ROLE_STUDIO_ADMIN)->first();
            if ($agentRole) {
                $agent->addRole($agentRole);
            }
        }

        $employee = User::where('type', User::ROLE_EMPLOYEE)->first();
        if (empty($employee)) {
            $employee = new User();
            $employee->name = 'Employee';
            $employee->email = 'employee@example.com';
            $employee->password = Hash::make(1234);
            $employee->avatar = 'uploads/users-avatar/avatar.png';
            $employee->parent = $agent?->id ?: $admin->id;
            $employee->type = User::ROLE_EMPLOYEE;
            $employee->is_enable_login = 1;
            $employee->lang = 'en';
            $employee->created_by = $admin->id;
            $employee->studio_id = $studioId;
            $employee->tenant_id = $tenantId;
            $employee->save();

            $employeeRole = Role::where('name', User::ROLE_EMPLOYEE)->first();
            if ($employeeRole) {
                $employee->addRole($employeeRole);
            }
        }
    }
}
