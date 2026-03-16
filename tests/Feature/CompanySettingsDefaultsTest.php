<?php

namespace Tests\Feature;

use App\Models\Settings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompanySettingsDefaultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_company_all_settings_backfills_missing_defaults_for_super_admin(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin-settings@example.com',
            'password' => Hash::make('password'),
            'type' => User::ROLE_SUPER_ADMIN,
            'parent' => 0,
            'created_by' => 0,
            'is_enable_login' => 1,
        ]);

        Cache::flush();

        $settings = getCompanyAllSettings($admin->id);

        $this->assertSame('local', $settings['storage_setting']);
        $this->assertSame('jpg,jpeg,png,xlsx,xls,csv,pdf', $settings['local_storage_validation']);
        $this->assertSame('smtp', $settings['mail_driver']);
        $this->assertSame('127.0.0.1', $settings['mail_host']);
        $this->assertSame('1025', $settings['mail_port']);
        $this->assertSame(config('app.name'), $settings['mail_from_name']);

        $this->assertDatabaseHas('settings', [
            'created_by' => $admin->id,
            'name' => 'storage_setting',
            'value' => 'local',
        ]);

        $this->assertDatabaseHas('settings', [
            'created_by' => $admin->id,
            'name' => 'mail_host',
            'value' => '127.0.0.1',
        ]);
    }

    public function test_smtp_settings_configured_accepts_mailpit_without_auth_fields(): void
    {
        $this->assertTrue(smtpSettingsConfigured([
            'mail_driver' => 'smtp',
            'mail_host' => '127.0.0.1',
            'mail_port' => '1025',
            'mail_username' => '',
            'mail_password' => '',
            'mail_encryption' => '',
            'mail_from_address' => 'hello@example.com',
            'mail_from_name' => 'Fitness Platform',
        ]));
    }
}
