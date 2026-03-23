<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('lifecycle_status')->default('draft')->after('status');
            $table->timestamp('trial_starts_at')->nullable()->after('lifecycle_status');
            $table->timestamp('trial_ends_at')->nullable()->after('trial_starts_at');
            $table->timestamp('activated_at')->nullable()->after('trial_ends_at');
            $table->timestamp('first_paid_at')->nullable()->after('activated_at');
            $table->timestamp('suspended_at')->nullable()->after('first_paid_at');
            $table->timestamp('cancelled_at')->nullable()->after('suspended_at');
            $table->timestamp('owner_created_at')->nullable()->after('cancelled_at');
            $table->timestamp('first_studio_created_at')->nullable()->after('owner_created_at');
            $table->timestamp('first_studio_manager_created_at')->nullable()->after('first_studio_created_at');
            $table->timestamp('first_seat_allocation_completed_at')->nullable()->after('first_studio_manager_created_at');
            $table->timestamp('first_payment_completed_at')->nullable()->after('first_seat_allocation_completed_at');
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->unsignedInteger('trial_days')->default(14)->after('storage_limit_bytes');
            $table->string('stripe_product_id')->nullable()->after('stripe_price_id');
        });

        Schema::create('top_up_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->unsignedInteger('seat_quantity')->default(0);
            $table->unsignedBigInteger('storage_bytes')->default(0);
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 10)->default('EUR');
            $table->string('stripe_price_id')->nullable();
            $table->string('stripe_product_id')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number')->unique();
            $table->string('status')->default('draft');
            $table->string('currency', 10)->default('EUR');
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('top_up_product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_type');
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_amount', 10, 2)->default(0);
            $table->decimal('line_total', 10, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('base_seat_limit_snapshot')->default(0)->after('status');
            $table->unsignedBigInteger('base_storage_limit_bytes_snapshot')->default(0)->after('base_seat_limit_snapshot');
            $table->unsignedInteger('seat_top_up_snapshot')->default(0)->after('base_storage_limit_bytes_snapshot');
            $table->unsignedBigInteger('storage_top_up_bytes_snapshot')->default(0)->after('seat_top_up_snapshot');
            $table->string('billing_cycle')->default('monthly')->after('storage_top_up_bytes_snapshot');
            $table->string('provider_status')->nullable()->after('provider_subscription_id');
            $table->timestamp('trial_conversion_at')->nullable()->after('ends_at');
        });

        Schema::table('subscription_requests', function (Blueprint $table) {
            $table->string('request_type')->default('plan_change')->after('seat_request_id');
            $table->foreignId('top_up_product_id')->nullable()->after('requested_plan_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('requested_quantity')->default(1)->after('top_up_product_id');
            $table->foreignId('invoice_id')->nullable()->after('provider_checkout_id')->constrained()->nullOnDelete();
            $table->json('meta')->nullable()->after('notes');
        });

        Schema::table('subscription_transactions', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('subscription_request_id')->constrained()->nullOnDelete();
            $table->string('transaction_type')->default('subscription')->after('provider_checkout_id');
            $table->foreignId('top_up_product_id')->nullable()->after('plan_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1)->after('top_up_product_id');
            $table->text('notes')->nullable()->after('payload');
        });

        Schema::table('entitlement_ledgers', function (Blueprint $table) {
            $table->foreignId('invoice_id')->nullable()->after('subscription_transaction_id')->constrained()->nullOnDelete();
            $table->foreignId('top_up_product_id')->nullable()->after('plan_id')->constrained()->nullOnDelete();
            $table->timestamp('expires_at')->nullable()->after('storage_delta_bytes');
        });

        Schema::table('storage_usage_snapshots', function (Blueprint $table) {
            $table->unsignedBigInteger('purchased_bytes_cache')->default(0)->after('used_bytes');
            $table->unsignedBigInteger('remaining_bytes_cache')->default(0)->after('purchased_bytes_cache');
        });

        $this->backfillLifecycleAndBillingState();
    }

    public function down(): void
    {
        Schema::table('storage_usage_snapshots', function (Blueprint $table) {
            $table->dropColumn(['purchased_bytes_cache', 'remaining_bytes_cache']);
        });

        Schema::table('entitlement_ledgers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropConstrainedForeignId('top_up_product_id');
            $table->dropColumn('expires_at');
        });

        Schema::table('subscription_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropConstrainedForeignId('top_up_product_id');
            $table->dropColumn(['transaction_type', 'quantity', 'notes']);
        });

        Schema::table('subscription_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('top_up_product_id');
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropColumn(['request_type', 'requested_quantity', 'meta']);
        });

        Schema::table('tenant_subscriptions', function (Blueprint $table) {
            $table->dropColumn([
                'base_seat_limit_snapshot',
                'base_storage_limit_bytes_snapshot',
                'seat_top_up_snapshot',
                'storage_top_up_bytes_snapshot',
                'billing_cycle',
                'provider_status',
                'trial_conversion_at',
            ]);
        });

        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('top_up_products');

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['description', 'trial_days', 'stripe_product_id']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'lifecycle_status',
                'trial_starts_at',
                'trial_ends_at',
                'activated_at',
                'first_paid_at',
                'suspended_at',
                'cancelled_at',
                'owner_created_at',
                'first_studio_created_at',
                'first_studio_manager_created_at',
                'first_seat_allocation_completed_at',
                'first_payment_completed_at',
            ]);
        });
    }

    private function backfillLifecycleAndBillingState(): void
    {
        DB::table('plans')->update([
            'trial_days' => 14,
            'description' => DB::raw("COALESCE(description, '')"),
        ]);

        DB::table('tenant_subscriptions')->update([
            'base_seat_limit_snapshot' => DB::raw('seat_limit_snapshot'),
            'base_storage_limit_bytes_snapshot' => DB::raw('storage_limit_bytes_snapshot'),
            'seat_top_up_snapshot' => 0,
            'storage_top_up_bytes_snapshot' => 0,
            'billing_cycle' => 'monthly',
            'provider_status' => DB::raw('status'),
        ]);

        $activeTenants = DB::table('tenants')->get(['id', 'created_at', 'owner_user_id']);
        foreach ($activeTenants as $tenant) {
            $firstStudioAt = DB::table('studios')->where('tenant_id', $tenant->id)->min('created_at');
            $firstStudioManagerAt = DB::table('users')
                ->where('tenant_id', $tenant->id)
                ->whereIn('type', ['studio_admin', 'agent'])
                ->min('created_at');
            $firstAllocationAt = DB::table('studio_manager_allocations')->where('tenant_id', $tenant->id)->min('created_at');
            $firstPaidAt = DB::table('subscription_transactions')
                ->where('tenant_id', $tenant->id)
                ->where('status', 'paid')
                ->min('paid_at');

            DB::table('tenants')
                ->where('id', $tenant->id)
                ->update([
                    'lifecycle_status' => $firstPaidAt ? 'active' : 'trial_active',
                    'trial_starts_at' => $firstPaidAt ? null : $tenant->created_at,
                    'trial_ends_at' => $firstPaidAt ? null : now()->addDays(14),
                    'activated_at' => $firstPaidAt ?: $tenant->created_at,
                    'first_paid_at' => $firstPaidAt,
                    'owner_created_at' => $tenant->created_at,
                    'first_studio_created_at' => $firstStudioAt,
                    'first_studio_manager_created_at' => $firstStudioManagerAt,
                    'first_seat_allocation_completed_at' => $firstAllocationAt,
                    'first_payment_completed_at' => $firstPaidAt,
                ]);

            $snapshot = DB::table('storage_usage_snapshots')->where('tenant_id', $tenant->id)->first();
            $purchasedBytes = (int) DB::table('tenant_subscriptions')
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->orderByDesc('id')
                ->value('storage_limit_bytes_snapshot');
            if ($snapshot) {
                DB::table('storage_usage_snapshots')
                    ->where('id', $snapshot->id)
                    ->update([
                        'purchased_bytes_cache' => $purchasedBytes,
                        'remaining_bytes_cache' => max($purchasedBytes - (int) $snapshot->used_bytes, 0),
                    ]);
            }
        }

        if (!DB::table('top_up_products')->exists()) {
            DB::table('top_up_products')->insert([
                [
                    'name' => 'Seat Pack 5',
                    'type' => 'seat',
                    'seat_quantity' => 5,
                    'storage_bytes' => 0,
                    'price' => 39.00,
                    'currency' => 'EUR',
                    'display_order' => 1,
                    'is_active' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Storage Pack 5 GB',
                    'type' => 'storage',
                    'seat_quantity' => 0,
                    'storage_bytes' => 5 * 1024 * 1024 * 1024,
                    'price' => 19.00,
                    'currency' => 'EUR',
                    'display_order' => 2,
                    'is_active' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }
};
