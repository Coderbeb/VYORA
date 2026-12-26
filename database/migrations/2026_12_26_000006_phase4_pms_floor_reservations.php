<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hotel_floors')) {
            Schema::create('hotel_floors', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->integer('floor_number');
                $table->string('floor_name', 100)->nullable();
                $table->string('wing', 60)->nullable();
                $table->text('floor_plan_image')->nullable();
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('housekeeping_tasks')) {
            Schema::create('housekeeping_tasks', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('room_id')->index();
                $table->uuid('booking_id')->nullable()->index();
                $table->string('task_type', 40)->default('CHECKOUT_CLEANING'); // CHECKOUT_CLEANING, DAILY_CLEANING, TURNDOWN_SERVICE, DEEP_CLEANING, MAINTENANCE_REQUEST, GUEST_REQUEST
                $table->string('priority', 20)->default('normal'); // low, normal, high, urgent
                $table->string('status', 30)->default('pending')->index(); // pending, assigned, in_progress, completed, verified
                $table->uuid('assigned_to')->nullable()->index();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->uuid('verified_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->json('checklist')->nullable();
                $table->text('issues_found')->nullable();
                $table->text('notes')->nullable();
                $table->json('photos_before')->nullable();
                $table->json('photos_after')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
                $table->foreign('room_id')->references('id')->on('rooms')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('hotel_service_catalog')) {
            Schema::create('hotel_service_catalog', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('name', 120);
                $table->string('service_type', 30)->default('laundry'); // laundry, spa, transport, amenity, maintenance
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->decimal('express_price', 10, 2)->nullable();
                $table->unsignedInteger('duration_minutes')->nullable();
                $table->boolean('requires_scheduling')->default(false);
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('floor_layouts')) {
            Schema::create('floor_layouts', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('name', 120);
                $table->json('layout_data')->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('table_reservations')) {
            Schema::create('table_reservations', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('guest_name', 150);
                $table->string('guest_phone', 50);
                $table->string('guest_email', 255)->nullable();
                $table->unsignedSmallInteger('party_size')->default(2);
                $table->date('reservation_date')->index();
                $table->string('time_slot', 20);
                $table->unsignedSmallInteger('duration_minutes')->default(90);
                $table->string('table_preference', 60)->nullable();
                $table->uuid('table_id')->nullable()->index();
                $table->string('status', 30)->default('confirmed')->index(); // pending, confirmed, seated, completed, cancelled, no_show
                $table->string('occasion', 60)->nullable();
                $table->text('special_requests')->nullable();
                $table->string('source', 30)->default('phone'); // phone, walk_in, website
                $table->text('notes')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('table_waitlist')) {
            Schema::create('table_waitlist', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('guest_name', 150);
                $table->string('guest_phone', 50)->nullable();
                $table->unsignedSmallInteger('party_size')->default(2);
                $table->unsignedSmallInteger('estimated_wait_minutes')->default(15);
                $table->string('status', 30)->default('waiting'); // waiting, notified, seated, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (Schema::hasTable('room_categories')) {
            Schema::table('room_categories', function (Blueprint $table) {
                foreach ([
                    'description' => fn () => $table->text('description')->nullable(),
                    'photos' => fn () => $table->json('photos')->nullable(),
                    'bed_type' => fn () => $table->string('bed_type', 40)->nullable(),
                    'room_size_sqft' => fn () => $table->unsignedInteger('room_size_sqft')->nullable(),
                    'view_type' => fn () => $table->string('view_type', 40)->nullable(),
                    'is_smoking_allowed' => fn () => $table->boolean('is_smoking_allowed')->default(false),
                    'extra_bed_available' => fn () => $table->boolean('extra_bed_available')->default(false),
                    'extra_bed_charge' => fn () => $table->decimal('extra_bed_charge', 10, 2)->default(0),
                ] as $col => $fn) {
                    if (!Schema::hasColumn('room_categories', $col)) $fn();
                }
            });
        }

        if (Schema::hasTable('rooms')) {
            Schema::table('rooms', function (Blueprint $table) {
                foreach ([
                    'wing' => fn () => $table->string('wing', 60)->nullable(),
                    'housekeeping_status' => fn () => $table->string('housekeeping_status', 30)->default('clean'),
                    'current_booking_id' => fn () => $table->uuid('current_booking_id')->nullable(),
                    'current_session_id' => fn () => $table->uuid('current_session_id')->nullable(),
                    'last_cleaned_at' => fn () => $table->timestamp('last_cleaned_at')->nullable(),
                    'last_inspected_by' => fn () => $table->uuid('last_inspected_by')->nullable(),
                    'notes' => fn () => $table->text('notes')->nullable(),
                    'qr_code_id' => fn () => $table->uuid('qr_code_id')->nullable(),
                    'is_active' => fn () => $table->boolean('is_active')->default(true),
                ] as $col => $fn) {
                    if (!Schema::hasColumn('rooms', $col)) $fn();
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                foreach ([
                    'booking_number' => fn () => $table->string('booking_number', 40)->nullable(),
                    'adults' => fn () => $table->unsignedSmallInteger('adults')->default(1),
                    'children' => fn () => $table->unsignedSmallInteger('children')->default(0),
                    'purpose_of_visit' => fn () => $table->string('purpose_of_visit', 40)->nullable(),
                    'booking_source' => fn () => $table->string('booking_source', 30)->default('walk_in'),
                    'ota_name' => fn () => $table->string('ota_name', 60)->nullable(),
                    'company_name' => fn () => $table->string('company_name', 150)->nullable(),
                    'company_gst' => fn () => $table->string('company_gst', 40)->nullable(),
                    'corporate_rate_applied' => fn () => $table->boolean('corporate_rate_applied')->default(false),
                    'extra_bed_charges' => fn () => $table->decimal('extra_bed_charges', 10, 2)->default(0),
                    'early_checkin_charge' => fn () => $table->decimal('early_checkin_charge', 10, 2)->default(0),
                    'late_checkout_charge' => fn () => $table->decimal('late_checkout_charge', 10, 2)->default(0),
                    'group_booking_id' => fn () => $table->uuid('group_booking_id')->nullable(),
                    'is_vip' => fn () => $table->boolean('is_vip')->default(false),
                    'cancellation_reason' => fn () => $table->text('cancellation_reason')->nullable(),
                    'booked_by' => fn () => $table->uuid('booked_by')->nullable(),
                ] as $col => $fn) {
                    if (!Schema::hasColumn('bookings', $col)) $fn();
                }
            });
        }

        if (Schema::hasTable('tables')) {
            Schema::table('tables', function (Blueprint $table) {
                foreach ([
                    'label' => fn () => $table->string('label', 80)->nullable(),
                    'seating_capacity' => fn () => $table->unsignedSmallInteger('seating_capacity')->default(4),
                    'shape' => fn () => $table->string('shape', 20)->default('square'),
                    'zone' => fn () => $table->string('zone', 40)->default('Indoor'),
                    'floor' => fn () => $table->integer('floor')->default(1),
                    'status' => fn () => $table->string('status', 30)->default('available'),
                    'assigned_waiter_id' => fn () => $table->uuid('assigned_waiter_id')->nullable(),
                    'qr_code_id' => fn () => $table->uuid('qr_code_id')->nullable(),
                    'position_x' => fn () => $table->integer('position_x')->default(0),
                    'position_y' => fn () => $table->integer('position_y')->default(0),
                    'notes' => fn () => $table->text('notes')->nullable(),
                ] as $col => $fn) {
                    if (!Schema::hasColumn('tables', $col)) $fn();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('table_waitlist');
        Schema::dropIfExists('table_reservations');
        Schema::dropIfExists('floor_layouts');
        Schema::dropIfExists('hotel_service_catalog');
        Schema::dropIfExists('housekeeping_tasks');
        Schema::dropIfExists('hotel_floors');
    }
};
