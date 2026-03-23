<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Settings;
use App\Models\StorageUsageSnapshot;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function createTenant(array $data, bool $startTrial = true): Tenant
    {
        return DB::transaction(function () use ($data, $startTrial) {
            $plan = isset($data['plan_id']) ? Plan::find($data['plan_id']) : Plan::query()->where('is_active', true)->orderBy('display_order')->first();
            $defaultTrialDays = max((int) (getPlatformSettings()['platform_default_trial_days'] ?? 7), 1);
            $tenantName = trim((string) $data['tenant_name']);
            $studioName = trim((string) ($data['studio_name'] ?? ($tenantName . ' HQ')));

            $owner = User::create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Hash::make($data['owner_password']),
                'avatar' => 'uploads/users-avatar/avatar.png',
                'parent' => 0,
                'type' => User::ROLE_SUPER_ADMIN,
                'mobile_number' => $data['owner_mobile_number'] ?? '+490000000000',
                'is_enable_login' => 1,
                'lang' => $data['lang'] ?? 'en',
                'created_by' => 0,
            ]);

            $tenant = Tenant::create([
                'name' => $tenantName,
                'slug' => $this->uniqueTenantSlug($tenantName),
                'status' => 'active',
                'lifecycle_status' => $startTrial ? 'trial_active' : 'draft',
                'owner_user_id' => $owner->id,
                'trial_starts_at' => $startTrial ? now() : null,
                'trial_ends_at' => $startTrial ? now()->addDays((int) ($plan?->trial_days ?? $defaultTrialDays)) : null,
                'owner_created_at' => $owner->created_at,
            ]);

            $studio = Studio::create([
                'tenant_id' => $tenant->id,
                'name' => $studioName,
                'location' => $data['studio_location'] ?? null,
                'operating_hours' => null,
                'is_active' => true,
                'capacity' => 0,
                'staffing_limit' => 0,
                'live_operational_snapshot' => null,
                'created_by' => $owner->id,
            ]);

            $owner->tenant_id = $tenant->id;
            $owner->studio_id = $studio->id;
            $owner->save();

            $subscriptionStatus = $startTrial ? 'trialing' : 'inactive';
            if ($plan) {
                TenantSubscription::create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan->id,
                    'status' => $subscriptionStatus,
                    'base_seat_limit_snapshot' => $plan->seat_limit,
                    'base_storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
                    'seat_top_up_snapshot' => 0,
                    'storage_top_up_bytes_snapshot' => 0,
                    'seat_limit_snapshot' => $plan->seat_limit,
                    'storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
                    'billing_cycle' => 'monthly',
                    'provider' => 'manual',
                    'provider_status' => $subscriptionStatus,
                    'starts_at' => now(),
                    'renews_at' => now()->addMonth(),
                ]);
            }

            StorageUsageSnapshot::firstOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'used_bytes' => 0,
                    'purchased_bytes_cache' => (int) ($plan?->storage_limit_bytes ?? 0),
                    'remaining_bytes_cache' => (int) ($plan?->storage_limit_bytes ?? 0),
                    'synced_at' => now(),
                ]
            );

            foreach (companySettingDefaults($owner->id) as $key => $value) {
                Settings::updateOrInsert(
                    [
                        'tenant_id' => $tenant->id,
                        'name' => $key,
                        'created_by' => $owner->id,
                    ],
                    [
                        'value' => $value ?? '',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            app(PermissionTableSeeder::class)->run();
            app(TenantSyncService::class)->sync($tenant);

            return $tenant->fresh(['owner', 'studios', 'activeSubscription.plan']);
        });
    }

    private function uniqueTenantSlug(string $tenantName): string
    {
        $base = Str::slug($tenantName);
        $slug = $base;
        $counter = 1;

        while (Tenant::query()->where('slug', $slug)->exists()) {
            $counter++;
            $slug = $base . '-' . $counter;
        }

        return $slug;
    }
}
