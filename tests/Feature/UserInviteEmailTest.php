<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Studio;
use App\Models\User;
use App\Models\Utility;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UserInviteEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_enabled_user_creation_sends_invite_email_and_backfills_template_defaults(): void
    {
        Mail::fake();
        Cache::flush();

        $studio = Studio::create([
            'name' => 'Default Studio',
            'created_by' => 1,
        ]);

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'studio_id' => $studio->id,
            'lang' => 'en',
        ]);

        User::create([
            'name' => 'Studio Admin',
            'email' => 'studioadmin@example.com',
            'password' => Hash::make('1234'),
            'parent' => $admin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $admin->id,
            'studio_id' => $studio->id,
            'lang' => 'en',
        ]);

        $adminRole = Role::create([
            'name' => User::ROLE_SUPER_ADMIN,
            'created_by' => 0,
        ]);
        $employeeRole = Role::create([
            'name' => User::ROLE_EMPLOYEE,
            'created_by' => $admin->id,
        ]);
        $userCreatePermission = Permission::create([
            'name' => 'user create',
            'guard_name' => 'web',
            'module' => 'General',
            'created_by' => $admin->id,
        ]);

        $adminRole->givePermission($userCreatePermission);
        $admin->addRole($adminRole);
        $this->actingAs($admin);

        $response = $this->post(route('admin.users.store'), [
            'name' => 'Employee One',
            'email' => 'employee1@example.com',
            'role' => $employeeRole->id,
            'mobile_no' => '+491234567890',
            'password_switch' => 'on',
            'studio_id' => $studio->id,
        ]);

        $response->assertRedirect(route('admin.users'));
        $response->assertSessionHas('success');

        $user = User::where('email', 'employee1@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('1', (string) $user->is_enable_login);
        $this->assertDatabaseHas('settings', [
            'created_by' => $admin->id,
            'name' => 'New User',
            'value' => '1',
        ]);
        $this->assertDatabaseHas('notification_templates', [
            'action' => Utility::NEW_USER_TEMPLATE_ACTION,
            'type' => 'mail',
            'module' => 'General',
        ]);
        $this->assertDatabaseHas('notification_template_langs', [
            'lang' => 'en',
            'subject' => Utility::NEW_USER_TEMPLATE_SUBJECT,
        ]);
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);

        Mail::assertSent(\App\Mail\CommonEmailTemplate::class);
    }

    public function test_login_disabled_user_creation_skips_invite_email(): void
    {
        Mail::fake();
        Cache::flush();

        $studio = Studio::create([
            'name' => 'Default Studio',
            'created_by' => 1,
        ]);

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'studio_id' => $studio->id,
            'lang' => 'en',
        ]);

        User::create([
            'name' => 'Studio Admin',
            'email' => 'studioadmin@example.com',
            'password' => Hash::make('1234'),
            'parent' => $admin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $admin->id,
            'studio_id' => $studio->id,
            'lang' => 'en',
        ]);

        $adminRole = Role::create([
            'name' => User::ROLE_SUPER_ADMIN,
            'created_by' => 0,
        ]);
        $employeeRole = Role::create([
            'name' => User::ROLE_EMPLOYEE,
            'created_by' => $admin->id,
        ]);
        $userCreatePermission = Permission::create([
            'name' => 'user create',
            'guard_name' => 'web',
            'module' => 'General',
            'created_by' => $admin->id,
        ]);

        $adminRole->givePermission($userCreatePermission);
        $admin->addRole($adminRole);
        $this->actingAs($admin);

        $response = $this->post(route('admin.users.store'), [
            'name' => 'Employee Two',
            'email' => 'employee2@example.com',
            'role' => $employeeRole->id,
            'mobile_no' => '+491234567891',
            'studio_id' => $studio->id,
        ]);

        $response->assertRedirect(route('admin.users'));
        $this->assertDatabaseHas('users', [
            'email' => 'employee2@example.com',
            'is_enable_login' => 0,
        ]);
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'employee2@example.com',
        ]);
        Mail::assertNothingSent();
    }
}
