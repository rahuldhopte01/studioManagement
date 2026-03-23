<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Knowledge;
use App\Models\Knowledgebasecategory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantLegacyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_super_admin_keeps_legacy_settings_and_content_access(): void
    {
        [$tenantOne, $tenantOneAdmin] = $this->makeTenant('Tenant One', 'owner1@example.com');
        [$tenantTwo] = $this->makeTenant('Tenant Two', 'owner2@example.com');

        $this->assignPermissions($tenantOneAdmin, [
            'settings manage',
            'faq manage',
            'faq create',
            'faq edit',
            'faq show',
            'faq delete',
            'knowledgebase manage',
            'knowledgebase create',
            'knowledgebase edit',
            'knowledgebase show',
            'knowledgebase delete',
            'knowledgebase-category manage',
            'knowledgebase-category create',
            'knowledgebase-category edit',
            'knowledgebase-category delete',
        ]);

        $categoryOne = Knowledgebasecategory::create([
            'tenant_id' => $tenantOne->id,
            'title' => 'Tenant One Category',
        ]);
        $categoryTwo = Knowledgebasecategory::create([
            'tenant_id' => $tenantTwo->id,
            'title' => 'Tenant Two Category',
        ]);

        Faq::create([
            'tenant_id' => $tenantOne->id,
            'title' => 'Tenant One FAQ',
            'description' => 'Visible',
        ]);
        Faq::create([
            'tenant_id' => $tenantTwo->id,
            'title' => 'Tenant Two FAQ',
            'description' => 'Hidden',
        ]);

        Knowledge::create([
            'tenant_id' => $tenantOne->id,
            'title' => 'Tenant One Knowledge',
            'description' => 'Visible knowledge',
            'category' => $categoryOne->id,
        ]);
        Knowledge::create([
            'tenant_id' => $tenantTwo->id,
            'title' => 'Tenant Two Knowledge',
            'description' => 'Hidden knowledge',
            'category' => $categoryTwo->id,
        ]);

        $this->actingAs($tenantOneAdmin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Brand settings');

        $this->actingAs($tenantOneAdmin)
            ->get(route('admin.faq'))
            ->assertOk()
            ->assertSee('Tenant One FAQ')
            ->assertDontSee('Tenant Two FAQ');

        $this->actingAs($tenantOneAdmin)
            ->get(route('admin.knowledge'))
            ->assertOk()
            ->assertSee('Tenant One Knowledge')
            ->assertDontSee('Tenant Two Knowledge');

        $this->actingAs($tenantOneAdmin)
            ->get(route('admin.knowledgecategory'))
            ->assertOk()
            ->assertSee('Tenant One Category')
            ->assertDontSee('Tenant Two Category');
    }

    private function makeTenant(string $tenantName, string $ownerEmail): array
    {
        $owner = User::create([
            'name' => $tenantName . ' Owner',
            'email' => $ownerEmail,
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $tenant = Tenant::create([
            'name' => $tenantName,
            'slug' => strtolower(str_replace(' ', '-', $tenantName)),
            'status' => 'active',
            'owner_user_id' => $owner->id,
        ]);

        $studio = Studio::create([
            'name' => $tenantName . ' Studio',
            'created_by' => $owner->id,
            'tenant_id' => $tenant->id,
        ]);

        $owner->tenant_id = $tenant->id;
        $owner->studio_id = $studio->id;
        $owner->save();

        return [$tenant, $owner, $studio];
    }

    private function assignPermissions(User $user, array $permissions): void
    {
        $role = Role::firstOrCreate(
            ['name' => User::ROLE_SUPER_ADMIN],
            ['created_by' => 0]
        );

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                [
                    'guard_name' => 'web',
                    'module' => 'General',
                    'created_by' => $user->id,
                ]
            );

            if (!$role->hasPermission($permissionName)) {
                $role->givePermission($permission);
            }
        }

        if (!$user->hasRole($role->name)) {
            $user->addRole($role);
        }
    }
}
