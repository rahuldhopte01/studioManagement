<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->timestamps();
        });

        foreach ([
            'users',
            'studios',
            'tickets',
            'conversions',
            'categories',
            'priorities',
            'settings',
            'custom_fields',
            'faqs',
            'knowledge',
            'knowledge_base_category',
            'contact_diaries',
            'notice_boards',
        ] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->unsignedBigInteger('tenant_id')->nullable()->index()->after('id');
                });
            }
        }

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('seat_limit');
            $table->unsignedBigInteger('storage_limit_bytes');
            $table->decimal('monthly_price', 10, 2)->default(0);
            $table->string('stripe_price_id')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('inactive');
            $table->unsignedInteger('seat_limit_snapshot')->default(0);
            $table->unsignedBigInteger('storage_limit_bytes_snapshot')->default(0);
            $table->string('provider')->default('manual');
            $table->string('provider_customer_id')->nullable();
            $table->string('provider_subscription_id')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('renews_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('current_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('requested_plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->unsignedBigInteger('seat_request_id')->nullable()->index();
            $table->string('status')->default('pending_checkout');
            $table->string('provider')->default('stripe');
            $table->string('provider_checkout_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider')->default('stripe');
            $table->string('provider_payment_id')->nullable();
            $table->string('provider_checkout_id')->nullable();
            $table->string('status')->default('pending');
            $table->string('currency', 10)->default('eur');
            $table->decimal('amount', 10, 2)->default(0);
            $table->json('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('entitlement_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tenant_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type');
            $table->integer('seat_delta')->default(0);
            $table->bigInteger('storage_delta_bytes')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_manager_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('studio_admin_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('employee_limit')->default(0);
            $table->foreignId('allocated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('seat_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('studio_admin_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('requested_employee_seats');
            $table->string('status')->default('pending');
            $table->text('reason')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('storage_usage_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('used_bytes')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        $this->backfillExistingData();
    }

    public function down(): void
    {
        foreach ([
            'notice_boards',
            'contact_diaries',
            'knowledge_base_category',
            'knowledge',
            'faqs',
            'custom_fields',
            'settings',
            'priorities',
            'categories',
            'conversions',
            'tickets',
            'studios',
            'users',
        ] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tenant_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('tenant_id');
                });
            }
        }

        Schema::dropIfExists('storage_usage_snapshots');
        Schema::dropIfExists('seat_requests');
        Schema::dropIfExists('studio_manager_allocations');
        Schema::dropIfExists('entitlement_ledgers');
        Schema::dropIfExists('subscription_transactions');
        Schema::dropIfExists('subscription_requests');
        Schema::dropIfExists('tenant_subscriptions');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('tenants');
    }

    private function backfillExistingData(): void
    {
        $starterPlanId = DB::table('plans')->insertGetId([
            'name' => 'Starter 15',
            'seat_limit' => 15,
            'storage_limit_bytes' => 5 * 1024 * 1024 * 1024,
            'monthly_price' => 99.00,
            'display_order' => 1,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('plans')->insert([
            [
                'name' => 'Growth 50',
                'seat_limit' => 50,
                'storage_limit_bytes' => 20 * 1024 * 1024 * 1024,
                'monthly_price' => 249.00,
                'display_order' => 2,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Scale 100',
                'seat_limit' => 100,
                'storage_limit_bytes' => 50 * 1024 * 1024 * 1024,
                'monthly_price' => 399.00,
                'display_order' => 3,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $superAdmins = DB::table('users')
            ->whereIn('type', ['super_admin', 'admin'])
            ->orderBy('id')
            ->get();

        if ($superAdmins->isEmpty() && DB::table('users')->exists()) {
            $superAdmins = collect([DB::table('users')->orderBy('id')->first()]);
        }

        foreach ($superAdmins as $user) {
            $tenantName = trim(($user->name ?: 'Default') . ' Tenant');
            $tenantId = DB::table('tenants')->insertGetId([
                'name' => $tenantName,
                'slug' => Str::slug($tenantName) . '-' . $user->id,
                'status' => 'active',
                'owner_user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $tenantUserIds = DB::table('users')
                ->where('id', $user->id)
                ->orWhere('created_by', $user->id)
                ->pluck('id')
                ->all();

            DB::table('users')->whereIn('id', $tenantUserIds)->update(['tenant_id' => $tenantId]);

            if (Schema::hasTable('studios')) {
                DB::table('studios')
                    ->where(function ($query) use ($user) {
                        $query->where('created_by', $user->id);
                        if (DB::table('studios')->where('created_by', $user->id)->count() === 0) {
                            $query->orWhereNull('created_by');
                        }
                    })
                    ->update(['tenant_id' => $tenantId]);
            }

            $studioIds = Schema::hasTable('studios')
                ? DB::table('studios')->where('tenant_id', $tenantId)->pluck('id')->all()
                : [];

            foreach (['categories', 'priorities'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)
                        ->when(Schema::hasColumn($table, 'created_by'), function ($query) use ($user) {
                            $query->where('created_by', $user->id);
                        }, function ($query) use ($studioIds) {
                            if (!empty($studioIds) && Schema::hasColumn($query->from, 'studio_id')) {
                                $query->whereIn('studio_id', $studioIds);
                            }
                        })
                        ->update(['tenant_id' => $tenantId]);
                }
            }

            foreach (['settings', 'custom_fields', 'contact_diaries', 'notice_boards'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'created_by')) {
                    DB::table($table)->where('created_by', $user->id)->update(['tenant_id' => $tenantId]);
                }
            }

            if (Schema::hasTable('tickets')) {
                DB::table('tickets')
                    ->where(function ($query) use ($tenantUserIds, $studioIds) {
                        if (!empty($tenantUserIds)) {
                            $query->whereIn('created_by', $tenantUserIds);
                        }
                        if (!empty($studioIds)) {
                            $query->orWhereIn('studio_id', $studioIds);
                        }
                    })
                    ->update(['tenant_id' => $tenantId]);
            }

            if (Schema::hasTable('conversions')) {
                $ticketIds = DB::table('tickets')->where('tenant_id', $tenantId)->pluck('id')->all();
                if (!empty($ticketIds)) {
                    DB::table('conversions')->whereIn('ticket_id', $ticketIds)->update(['tenant_id' => $tenantId]);
                }
            }

            foreach (['faqs', 'knowledge', 'knowledge_base_category'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)
                        ->whereNull('tenant_id')
                        ->update(['tenant_id' => $tenantId]);
                }
            }

            DB::table('tenant_subscriptions')->insert([
                'tenant_id' => $tenantId,
                'plan_id' => $starterPlanId,
                'status' => 'active',
                'seat_limit_snapshot' => 15,
                'storage_limit_bytes_snapshot' => 5 * 1024 * 1024 * 1024,
                'provider' => 'manual',
                'starts_at' => now(),
                'renews_at' => now()->addMonth(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('storage_usage_snapshots')->insert([
                'tenant_id' => $tenantId,
                'used_bytes' => 0,
                'synced_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $studioAdmins = DB::table('users')
                ->where('tenant_id', $tenantId)
                ->whereIn('type', ['studio_admin', 'agent'])
                ->get(['id']);

            foreach ($studioAdmins as $studioAdmin) {
                $employeeCount = DB::table('users')
                    ->where('parent', $studioAdmin->id)
                    ->whereIn('type', ['employee', 'customer'])
                    ->count();

                DB::table('studio_manager_allocations')->insert([
                    'tenant_id' => $tenantId,
                    'studio_admin_user_id' => $studioAdmin->id,
                    'employee_limit' => $employeeCount,
                    'allocated_by_user_id' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $firstTenantId = DB::table('tenants')->orderBy('id')->value('id');
        if ($firstTenantId) {
            foreach ([
                'users',
                'studios',
                'tickets',
                'conversions',
                'categories',
                'priorities',
                'settings',
                'custom_fields',
                'faqs',
                'knowledge',
                'knowledge_base_category',
                'contact_diaries',
                'notice_boards',
            ] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                    DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $firstTenantId]);
                }
            }
        }
    }
};
