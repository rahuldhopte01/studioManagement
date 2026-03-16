<?php

namespace Database\Seeders;

use App\Models\Settings;
use App\Models\Studio;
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
            $agent->save();

            $agentRole = Role::where('name', User::ROLE_STUDIO_ADMIN)->first();
            if ($agentRole) {
                $agent->addRole($agentRole);
            }
        }
    }
}
