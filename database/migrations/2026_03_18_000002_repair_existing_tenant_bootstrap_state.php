<?php

use App\Models\Plan;
use App\Models\Settings;
use App\Models\StorageUsageSnapshot;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\TenantSyncService;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $starterPlan = Plan::query()->where('is_active', true)->orderBy('display_order')->first();

            User::query()
                ->whereIn('type', [User::ROLE_SUPER_ADMIN, 'admin'])
                ->orderBy('id')
                ->get()
                ->each(function (User $owner) use ($starterPlan) {
                    $tenant = Tenant::query()
                        ->where('owner_user_id', $owner->id)
                        ->first();

                    if (!$tenant) {
                        $tenantName = trim(($owner->name ?: 'Default') . ' Tenant');
                        $baseSlug = Str::slug($tenantName) ?: 'tenant';
                        $slug = $baseSlug;
                        $counter = 1;

                        while (Tenant::query()->where('slug', $slug)->exists()) {
                            $counter++;
                            $slug = $baseSlug . '-' . $counter;
                        }

                        $tenant = Tenant::create([
                            'name' => $tenantName,
                            'slug' => $slug,
                            'status' => 'active',
                            'lifecycle_status' => 'trial_active',
                            'owner_user_id' => $owner->id,
                            'trial_starts_at' => now(),
                            'trial_ends_at' => now()->addDays((int) ($starterPlan?->trial_days ?? 14)),
                            'activated_at' => now(),
                            'owner_created_at' => $owner->created_at,
                        ]);
                    }

                    $tenantUserIds = User::query()
                        ->where('id', $owner->id)
                        ->orWhere('created_by', $owner->id)
                        ->pluck('id')
                        ->all();

                    User::query()
                        ->whereIn('id', $tenantUserIds)
                        ->update(['tenant_id' => $tenant->id]);

                    $studioIds = User::query()
                        ->whereIn('id', $tenantUserIds)
                        ->whereNotNull('studio_id')
                        ->pluck('studio_id')
                        ->unique()
                        ->values()
                        ->all();

                    if (!empty($studioIds)) {
                        Studio::query()
                            ->whereIn('id', $studioIds)
                            ->update(['tenant_id' => $tenant->id]);
                    }

                    foreach (companySettingDefaults($owner->id) as $key => $value) {
                        Settings::updateOrInsert(
                            [
                                'name' => $key,
                                'created_by' => $owner->id,
                            ],
                            [
                                'tenant_id' => $tenant->id,
                                'value' => $value ?? '',
                                'updated_at' => now(),
                                'created_at' => now(),
                            ]
                        );
                    }

                    Settings::query()
                        ->where('created_by', $owner->id)
                        ->whereNull('tenant_id')
                        ->update(['tenant_id' => $tenant->id]);

                    foreach (['categories', 'priorities', 'tickets', 'conversions', 'custom_fields', 'faqs', 'knowledge', 'knowledge_base_category', 'contact_diaries', 'notice_boards'] as $table) {
                        if (!DB::getSchemaBuilder()->hasTable($table) || !DB::getSchemaBuilder()->hasColumn($table, 'tenant_id')) {
                            continue;
                        }

                        $query = DB::table($table)->whereNull('tenant_id');

                        if (DB::getSchemaBuilder()->hasColumn($table, 'created_by')) {
                            $query->whereIn('created_by', $tenantUserIds);
                        } elseif (DB::getSchemaBuilder()->hasColumn($table, 'studio_id') && !empty($studioIds)) {
                            $query->whereIn('studio_id', $studioIds);
                        }

                        $query->update(['tenant_id' => $tenant->id]);
                    }

                    if ($starterPlan && !TenantSubscription::query()->where('tenant_id', $tenant->id)->exists()) {
                        TenantSubscription::create([
                            'tenant_id' => $tenant->id,
                            'plan_id' => $starterPlan->id,
                            'status' => 'trialing',
                            'base_seat_limit_snapshot' => $starterPlan->seat_limit,
                            'base_storage_limit_bytes_snapshot' => $starterPlan->storage_limit_bytes,
                            'seat_top_up_snapshot' => 0,
                            'storage_top_up_bytes_snapshot' => 0,
                            'seat_limit_snapshot' => $starterPlan->seat_limit,
                            'storage_limit_bytes_snapshot' => $starterPlan->storage_limit_bytes,
                            'billing_cycle' => 'monthly',
                            'provider' => 'manual',
                            'provider_status' => 'trialing',
                            'starts_at' => now(),
                            'renews_at' => now()->addMonth(),
                        ]);
                    }

                    StorageUsageSnapshot::firstOrCreate(
                        ['tenant_id' => $tenant->id],
                        [
                            'used_bytes' => 0,
                            'purchased_bytes_cache' => (int) ($starterPlan?->storage_limit_bytes ?? 0),
                            'remaining_bytes_cache' => (int) ($starterPlan?->storage_limit_bytes ?? 0),
                            'synced_at' => now(),
                        ]
                    );
                });

            app(PermissionTableSeeder::class)->run();

            Tenant::query()->each(function (Tenant $tenant) {
                app(TenantSyncService::class)->sync($tenant);
            });
        });
    }

    public function down(): void
    {
        // Repair-only migration.
    }
};
