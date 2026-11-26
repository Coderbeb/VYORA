<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_service_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('owner_id');
            $table->integer('table_number');
            $table->string('type', 20)->default('waiter'); // waiter, water
            $table->string('status', 20)->default('pending'); // pending, acknowledged, completed
            $table->uuid('handled_by_staff_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status', 'created_at'], 'tsr_owner_status_created_idx');
            $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_service_requests');
    }
};
