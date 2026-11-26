<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update owners table with venue address, takeaway toggle, and restaurant's own Razorpay keys
        Schema::table('owners', function (Blueprint $table) {
            $table->text('address')->nullable()->after('cuisine');
            $table->text('google_maps_link')->nullable()->after('address');
            $table->boolean('takeaway_enabled')->default(true)->after('google_maps_link');
            $table->string('razorpay_key_id', 255)->nullable()->after('takeaway_enabled');
            $table->string('razorpay_key_secret', 255)->nullable()->after('razorpay_key_id');
        });

        // 2. Update orders table with takeaway & payment fields
        Schema::table('orders', function (Blueprint $table) {
            $table->integer('table_number')->nullable()->change();
            $table->string('customer_name', 255)->nullable()->after('table_number');
            $table->string('customer_phone', 50)->nullable()->after('customer_name');
            $table->string('pickup_token', 20)->nullable()->after('customer_phone');
            $table->string('payment_method', 20)->default('cash')->after('total_amount'); // cash, razorpay
            $table->string('payment_status', 20)->default('pending')->after('payment_method'); // pending, paid, failed
            $table->string('razorpay_payment_id', 255)->nullable()->after('payment_status');
            $table->timestamp('pickup_ready_at')->nullable()->after('completed_at');

            $table->index('pickup_token');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['pickup_token']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn([
                'customer_name',
                'customer_phone',
                'pickup_token',
                'payment_method',
                'payment_status',
                'razorpay_payment_id',
                'pickup_ready_at',
            ]);
        });

        Schema::table('owners', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'google_maps_link',
                'takeaway_enabled',
                'razorpay_key_id',
                'razorpay_key_secret',
            ]);
        });
    }
};
