<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('subject', 180);
                $table->string('category', 40)->default('general'); // billing, technical, qr, general
                $table->string('priority', 20)->default('normal'); // low, normal, high, urgent
                $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('support_ticket_messages')) {
            Schema::create('support_ticket_messages', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('ticket_id')->index();
                $table->string('sender_type', 20)->default('owner'); // owner, superadmin
                $table->uuid('sender_id')->nullable();
                $table->text('message');
                $table->timestamps();
                $table->foreign('ticket_id')->references('id')->on('support_tickets')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('platform_announcements')) {
            Schema::create('platform_announcements', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title', 180);
                $table->text('body');
                $table->string('audience', 30)->default('all'); // all, hotel, restaurant
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('impersonation_logs')) {
            Schema::create('impersonation_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('superadmin_id')->index();
                $table->uuid('target_owner_id')->index();
                $table->text('reason')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('started_at')->useCurrent();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonation_logs');
        Schema::dropIfExists('platform_announcements');
        Schema::dropIfExists('support_ticket_messages');
        Schema::dropIfExists('support_tickets');
    }
};
