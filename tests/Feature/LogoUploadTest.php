<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Settings;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_logo_upload_preserves_uploaded_extension(): void
    {
        Storage::fake('local');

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

        $role = Role::create([
            'name' => User::ROLE_SUPER_ADMIN,
            'created_by' => 0,
        ]);

        $permission = Permission::create([
            'name' => 'settings manage',
            'guard_name' => 'web',
            'module' => 'General',
            'created_by' => $admin->id,
        ]);

        $role->givePermission($permission);
        $admin->addRole($role);

        $response = $this->actingAs($admin)->post(route('admin.settings.store'), [
            'app_name' => 'Fitness Platform',
            'footer_text' => 'Footer',
            'default_language' => 'en',
            'timezone' => 'Europe/Berlin',
            'color' => 'theme-2',
            'color_flag' => 'false',
            'custom_color' => '#000000',
            'faq' => 'on',
            'knowledge_base' => 'on',
            'cust_theme_bg' => 'on',
            'cust_darklayout' => 'off',
            'dark_logo' => UploadedFile::fake()->image('brand-logo.jpg'),
        ]);

        $response->assertRedirect();

        $storedLogo = Settings::where('name', 'dark_logo')->value('value');

        $this->assertNotNull($storedLogo);
        $this->assertStringEndsWith('.jpg', $storedLogo);
        Storage::disk('local')->assertExists(str_replace('uploads/', '', $storedLogo));
    }
}
