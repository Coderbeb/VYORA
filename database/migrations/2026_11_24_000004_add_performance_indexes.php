<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['owner_id', 'status'], 'idx_orders_owner_status');
            $table->index(['table_number', 'status'], 'idx_orders_table_status');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['room_id', 'status'], 'idx_bookings_room_status');
            $table->index(['owner_id', 'status'], 'idx_bookings_owner_status');
        });

        Schema::table('hotel_service_requests', function (Blueprint $table) {
            $table->index(['owner_id', 'status'], 'idx_hotel_services_owner_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_owner_status');
            $table->dropIndex('idx_orders_table_status');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('idx_bookings_room_status');
            $table->dropIndex('idx_bookings_owner_status');
        });

        Schema::table('hotel_service_requests', function (Blueprint $table) {
            $table->dropIndex('idx_hotel_services_owner_status');
        });
    }
};
