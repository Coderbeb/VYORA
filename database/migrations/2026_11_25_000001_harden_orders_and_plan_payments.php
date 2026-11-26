<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'razorpay_order_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('razorpay_order_id', 191)->nullable()->index()->after('payment_status');
            });
        }

        if (!Schema::hasTable('plan_upgrade_orders')) {
            Schema::create('plan_upgrade_orders', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('plan_id')->index();
                $table->string('billing_cycle', 32)->default('monthly');
                $table->decimal('amount', 10, 2);
                $table->string('currency', 16)->default('INR');
                $table->string('razorpay_order_id', 191)->unique();
                $table->string('razorpay_payment_id', 191)->nullable()->unique();
                $table->string('status', 32)->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_upgrade_orders');

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'razorpay_order_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['razorpay_order_id']);
                $table->dropColumn('razorpay_order_id');
            });
        }
    }
};
