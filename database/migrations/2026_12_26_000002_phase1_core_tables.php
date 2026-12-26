<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Audit Logs (immutable trail for critical actions)
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->nullable()->index();
                $table->string('actor_type', 40)->default('system'); // owner, staff, superadmin, guest, system
                $table->uuid('actor_id')->nullable();
                $table->string('actor_name', 150)->nullable();
                $table->string('action', 100)->index();
                $table->string('entity_type', 80)->nullable();
                $table->string('entity_id', 80)->nullable();
                $table->json('before_data')->nullable();
                $table->json('after_data')->nullable();
                $table->text('reason')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['owner_id', 'created_at'], 'idx_audit_owner_created');
                $table->index(['entity_type', 'entity_id'], 'idx_audit_entity');
            });
        }

        // 2. Persistent In-App Notifications
        if (!Schema::hasTable('in_app_notifications')) {
            Schema::create('in_app_notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('recipient_type', 30)->default('owner'); // owner, staff, guest, superadmin
                $table->uuid('recipient_id')->nullable()->index();
                $table->string('type', 60)->index();
                $table->string('title', 180);
                $table->text('message');
                $table->json('data')->nullable();
                $table->string('channel', 20)->default('in_app'); // in_app, push, email, sound
                $table->string('priority', 20)->default('normal'); // normal, high, urgent
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['owner_id', 'is_read', 'created_at'], 'idx_notif_owner_read');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 3. Hotel Common Areas (Lobby, Pool, Gym, Spa, Terrace, etc.)
        if (!Schema::hasTable('property_areas')) {
            Schema::create('property_areas', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('name', 120);
                $table->string('area_code', 40);
                $table->string('area_type', 40)->default('lobby'); // lobby, pool, gym, spa, lounge, other
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['owner_id', 'area_code'], 'uniq_owner_area_code');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 4. Managed QR Codes (lazy-synced for legacy tables/rooms; never breaks old printed QRs)
        if (!Schema::hasTable('qr_codes')) {
            Schema::create('qr_codes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('type', 20)->index(); // table, room, area
                $table->uuid('linked_entity_id')->index();
                $table->string('short_code', 60)->nullable()->unique();
                $table->text('qr_url');
                $table->boolean('is_active')->default(true);
                $table->json('style_config')->nullable();
                $table->unsignedBigInteger('total_scans')->default(0);
                $table->timestamp('last_scanned_at')->nullable();
                $table->unsignedInteger('regenerated_count')->default(0);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->unique(['type', 'linked_entity_id'], 'uniq_qr_type_entity');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 5. Persistent Guest Sessions (runs alongside stateless JWT tokens)
        if (!Schema::hasTable('guest_sessions')) {
            Schema::create('guest_sessions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('session_code', 40)->unique();
                $table->uuid('owner_id')->index();
                $table->string('property_type', 20)->default('RESTAURANT');
                $table->string('session_type', 30)->default('dine_in'); // dine_in, room_service, area_service, takeaway
                $table->string('location_type', 20)->default('table'); // table, room, area, counter
                $table->uuid('location_id')->nullable()->index();
                $table->string('location_label', 120)->nullable();
                $table->string('status', 30)->default('active')->index(); // active, bill_requested, payment_pending, closed, expired, disputed
                $table->string('guest_name', 150)->nullable();
                $table->string('guest_phone', 50)->nullable();
                $table->unsignedSmallInteger('guest_count')->nullable();
                $table->uuid('booking_id')->nullable()->index();
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('delivery_charge', 12, 2)->default(0);
                $table->decimal('service_charge', 12, 2)->default(0);
                $table->decimal('grand_total', 12, 2)->default(0);
                $table->string('payment_status', 30)->default('unpaid'); // unpaid, partially_paid, paid
                $table->string('payment_method', 30)->nullable();
                $table->decimal('amount_received', 12, 2)->default(0);
                $table->decimal('change_returned', 12, 2)->default(0);
                $table->decimal('tip_amount', 12, 2)->default(0);
                $table->string('device_info', 255)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('notes')->nullable();
                $table->json('flags')->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('bill_requested_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->uuid('closed_by')->nullable();
                $table->timestamp('last_activity_at')->nullable();
                $table->timestamp('auto_expire_at')->nullable();
                $table->timestamps();

                $table->index(['owner_id', 'status', 'created_at'], 'idx_gsess_owner_status');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 6. Persistent Bills / Invoices
        if (!Schema::hasTable('bills')) {
            Schema::create('bills', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('bill_number', 50)->unique();
                $table->uuid('owner_id')->index();
                $table->uuid('session_id')->nullable()->index();
                $table->uuid('booking_id')->nullable()->index();
                $table->uuid('order_id')->nullable()->index();
                $table->string('bill_type', 30)->default('dine_in'); // dine_in, room_folio, takeaway
                $table->json('line_items')->nullable();
                $table->decimal('food_subtotal', 12, 2)->default(0);
                $table->decimal('services_subtotal', 12, 2)->default(0);
                $table->decimal('room_charges', 12, 2)->default(0);
                $table->decimal('partner_delivery_charges', 12, 2)->default(0);
                $table->decimal('packaging_charges', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->text('discount_reason')->nullable();
                $table->string('coupon_code', 50)->nullable();
                $table->decimal('service_charge_amount', 12, 2)->default(0);
                $table->json('tax_breakup')->nullable();
                $table->decimal('total_tax', 12, 2)->default(0);
                $table->decimal('round_off', 10, 2)->default(0);
                $table->decimal('grand_total', 12, 2)->default(0);
                $table->decimal('advance_deducted', 12, 2)->default(0);
                $table->decimal('interim_paid', 12, 2)->default(0);
                $table->decimal('balance_due', 12, 2)->default(0);
                $table->string('payment_status', 30)->default('unpaid')->index(); // unpaid, partially_paid, paid, refunded
                $table->string('payment_method', 30)->nullable(); // cash, razorpay, upi, split
                $table->decimal('amount_received', 12, 2)->default(0);
                $table->decimal('change_returned', 12, 2)->default(0);
                $table->decimal('tip_amount', 12, 2)->default(0);
                $table->timestamp('paid_at')->nullable();
                $table->uuid('received_by')->nullable();
                $table->string('generated_by', 80)->nullable();
                $table->boolean('printed')->default(false);
                $table->boolean('emailed')->default(false);
                $table->string('email_sent_to', 255)->nullable();
                $table->text('notes')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->index(['owner_id', 'payment_status', 'created_at'], 'idx_bills_owner_pay');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 7. Bill Payments (supports split / interim partial payments)
        if (!Schema::hasTable('bill_payments')) {
            Schema::create('bill_payments', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('bill_id')->index();
                $table->uuid('owner_id')->index();
                $table->decimal('amount', 12, 2);
                $table->string('payment_method', 30)->default('cash');
                $table->string('reference', 191)->nullable();
                $table->boolean('is_interim')->default(false);
                $table->uuid('received_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('paid_at')->useCurrent();
                $table->timestamps();

                $table->foreign('bill_id')->references('id')->on('bills')->onDelete('cascade');
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        // 8. Email Password Reset Tokens for Vyora Owners & Staff (NO OTP)
        if (!Schema::hasTable('owner_password_resets')) {
            Schema::create('owner_password_resets', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('email', 255)->index();
                $table->string('account_type', 20)->default('owner'); // owner, staff
                $table->uuid('account_id')->index();
                $table->string('token_hash', 64)->unique();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_password_resets');
        Schema::dropIfExists('bill_payments');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('guest_sessions');
        Schema::dropIfExists('qr_codes');
        Schema::dropIfExists('property_areas');
        Schema::dropIfExists('in_app_notifications');
        Schema::dropIfExists('audit_logs');
    }
};
