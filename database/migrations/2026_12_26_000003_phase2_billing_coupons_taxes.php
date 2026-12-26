<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Coupons & Promo Codes
        if (!Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('code', 50);
                $table->string('description', 255)->nullable();
                $table->string('discount_type', 20)->default('percent'); // percent, flat
                $table->decimal('discount_value', 10, 2);
                $table->decimal('min_order_value', 10, 2)->default(0);
                $table->decimal('max_discount_amount', 10, 2)->nullable();
                $table->timestamp('valid_from')->nullable();
                $table->timestamp('valid_until')->nullable();
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->unsignedInteger('per_user_limit')->nullable();
                $table->string('applicable_on', 20)->default('all'); // all, categories, items
                $table->json('applicable_ids')->nullable();
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['owner_id', 'code'], 'uniq_owner_coupon_code');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 2. Coupon Redemptions
        if (!Schema::hasTable('coupon_redemptions')) {
            Schema::create('coupon_redemptions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('coupon_id')->index();
                $table->uuid('owner_id')->index();
                $table->uuid('order_id')->nullable()->index();
                $table->uuid('bill_id')->nullable()->index();
                $table->string('customer_phone', 50)->nullable()->index();
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->timestamp('redeemed_at')->useCurrent();
                $table->timestamps();

                $table->foreign('coupon_id')->references('id')->on('coupons')->onDelete('cascade');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 3. Day-End Cash Reconciliations
        if (!Schema::hasTable('cash_reconciliations')) {
            Schema::create('cash_reconciliations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->date('business_date');
                $table->decimal('opening_float', 12, 2)->default(0);
                $table->decimal('expected_cash', 12, 2)->default(0);
                $table->decimal('counted_cash', 12, 2)->default(0);
                $table->decimal('variance', 12, 2)->default(0);
                $table->decimal('total_online', 12, 2)->default(0);
                $table->decimal('total_tips', 12, 2)->default(0);
                $table->decimal('total_discounts', 12, 2)->default(0);
                $table->unsignedInteger('bills_count')->default(0);
                $table->uuid('closed_by')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('closed');
                $table->timestamps();

                $table->unique(['owner_id', 'business_date'], 'uniq_owner_recon_date');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 4. Category-wise tax rate
        if (Schema::hasTable('menu_categories') && !Schema::hasColumn('menu_categories', 'tax_rate')) {
            Schema::table('menu_categories', function (Blueprint $table) {
                $table->decimal('tax_rate', 5, 2)->nullable();
            });
        }

        // 5. Additive billing/discount/tip fields on orders
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'discount_amount')) {
                    $table->decimal('discount_amount', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('orders', 'discount_reason')) {
                    $table->text('discount_reason')->nullable();
                }
                if (!Schema::hasColumn('orders', 'coupon_code')) {
                    $table->string('coupon_code', 50)->nullable();
                }
                if (!Schema::hasColumn('orders', 'tax_amount')) {
                    $table->decimal('tax_amount', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('orders', 'service_charge_amount')) {
                    $table->decimal('service_charge_amount', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('orders', 'tip_amount')) {
                    $table->decimal('tip_amount', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('orders', 'bill_requested_at')) {
                    $table->timestamp('bill_requested_at')->nullable();
                }
            });
        }

        // 6. Additive complimentary/discount fields on order_items
        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('order_items', 'is_complimentary')) {
                    $table->boolean('is_complimentary')->default(false);
                }
                if (!Schema::hasColumn('order_items', 'complimentary_reason')) {
                    $table->text('complimentary_reason')->nullable();
                }
                if (!Schema::hasColumn('order_items', 'discount_amount')) {
                    $table->decimal('discount_amount', 12, 2)->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                foreach (['is_complimentary', 'complimentary_reason', 'discount_amount'] as $col) {
                    if (Schema::hasColumn('order_items', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach (['discount_amount', 'discount_reason', 'coupon_code', 'tax_amount', 'service_charge_amount', 'tip_amount', 'bill_requested_at'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('menu_categories') && Schema::hasColumn('menu_categories', 'tax_rate')) {
            Schema::table('menu_categories', function (Blueprint $table) {
                $table->dropColumn('tax_rate');
            });
        }

        Schema::dropIfExists('cash_reconciliations');
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupons');
    }
};
