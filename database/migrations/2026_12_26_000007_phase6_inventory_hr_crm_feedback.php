<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // INVENTORY & STOCK
        if (!Schema::hasTable('ingredients')) {
            Schema::create('ingredients', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('name', 150);
                $table->string('category', 60)->default('general'); // meat, dairy, grains, spices, vegetables, amenity, linen, minibar
                $table->string('unit', 20)->default('kg');
                $table->decimal('current_stock', 12, 3)->default(0);
                $table->decimal('minimum_stock_level', 12, 3)->default(0);
                $table->decimal('maximum_stock_level', 12, 3)->nullable();
                $table->decimal('cost_per_unit', 10, 2)->default(0);
                $table->decimal('average_cost_per_unit', 10, 2)->default(0);
                $table->string('storage_location', 80)->nullable();
                $table->boolean('expiry_tracking')->default(false);
                $table->unsignedInteger('shelf_life_days')->nullable();
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('recipe_ingredients')) {
            Schema::create('recipe_ingredients', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('menu_item_id')->index();
                $table->uuid('ingredient_id')->index();
                $table->decimal('quantity_used', 12, 3);
                $table->string('unit', 20)->default('g');
                $table->boolean('auto_unavailable_when_out')->default(false);
                $table->timestamps();
                $table->foreign('menu_item_id')->references('id')->on('menu_items')->onDelete('cascade');
                $table->foreign('ingredient_id')->references('id')->on('ingredients')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('name', 150);
                $table->string('contact_name', 120)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 255)->nullable();
                $table->text('items_supplied')->nullable();
                $table->string('payment_terms', 120)->nullable();
                $table->softDeletes();
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('vendor_id')->index();
                $table->string('po_number', 50);
                $table->string('status', 20)->default('draft'); // draft, sent, partial, received
                $table->date('expected_delivery_date')->nullable();
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('unpaid');
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
                $table->foreign('vendor_id')->references('id')->on('vendors')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('purchase_order_items')) {
            Schema::create('purchase_order_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('purchase_order_id')->index();
                $table->uuid('ingredient_id')->index();
                $table->decimal('ordered_qty', 12, 3);
                $table->decimal('received_qty', 12, 3)->default(0);
                $table->decimal('unit_price', 10, 2)->default(0);
                $table->timestamps();
                $table->foreign('purchase_order_id')->references('id')->on('purchase_orders')->onDelete('cascade');
                $table->foreign('ingredient_id')->references('id')->on('ingredients')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('wastage_logs')) {
            Schema::create('wastage_logs', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('ingredient_id')->index();
                $table->decimal('quantity_wasted', 12, 3);
                $table->decimal('estimated_cost', 12, 2)->default(0);
                $table->string('reason', 60)->default('spoiled'); // expired, spoiled, spillage, returned
                $table->uuid('recorded_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
                $table->foreign('ingredient_id')->references('id')->on('ingredients')->onDelete('cascade');
            });
        }

        // STAFF HR (Shifts, Attendance, Leave)
        if (!Schema::hasTable('staff_attendance')) {
            Schema::create('staff_attendance', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('staff_id')->index();
                $table->date('work_date')->index();
                $table->timestamp('clock_in_at')->nullable();
                $table->timestamp('clock_out_at')->nullable();
                $table->string('status', 20)->default('present'); // present, late, absent, leave
                $table->decimal('overtime_hours', 6, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
                $table->foreign('staff_id')->references('id')->on('staff_members')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('staff_leave_requests')) {
            Schema::create('staff_leave_requests', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('staff_id')->index();
                $table->string('leave_type', 20)->default('casual'); // casual, sick, personal
                $table->date('start_date');
                $table->date('end_date');
                $table->text('reason')->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->uuid('reviewed_by')->nullable();
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
                $table->foreign('staff_id')->references('id')->on('staff_members')->onDelete('cascade');
            });
        }

        // GUEST CRM & LOYALTY
        if (Schema::hasTable('guests')) {
            Schema::table('guests', function (Blueprint $table) {
                foreach ([
                    'address' => fn () => $table->text('address')->nullable(),
                    'nationality' => fn () => $table->string('nationality', 80)->nullable(),
                    'dietary_preference' => fn () => $table->string('dietary_preference', 40)->nullable(),
                    'allergies' => fn () => $table->text('allergies')->nullable(),
                    'is_vip' => fn () => $table->boolean('is_vip')->default(false),
                    'is_regular' => fn () => $table->boolean('is_regular')->default(false),
                    'is_blacklisted' => fn () => $table->boolean('is_blacklisted')->default(false),
                    'custom_tags' => fn () => $table->json('custom_tags')->nullable(),
                    'notes' => fn () => $table->text('notes')->nullable(),
                    'loyalty_points' => fn () => $table->integer('loyalty_points')->default(0),
                    'loyalty_tier' => fn () => $table->string('loyalty_tier', 20)->default('bronze'),
                    'total_visits' => fn () => $table->unsignedInteger('total_visits')->default(1),
                    'lifetime_spend' => fn () => $table->decimal('lifetime_spend', 12, 2)->default(0),
                ] as $col => $fn) {
                    if (!Schema::hasColumn('guests', $col)) $fn();
                }
            });
        }

        if (!Schema::hasTable('loyalty_transactions')) {
            Schema::create('loyalty_transactions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('guest_id')->index();
                $table->integer('points_delta');
                $table->string('type', 20)->default('earn'); // earn, redeem, adjust
                $table->string('reference', 120)->nullable();
                $table->timestamps();
                $table->foreign('guest_id')->references('id')->on('guests')->onDelete('cascade');
            });
        }

        // FEEDBACK & RATINGS
        if (!Schema::hasTable('feedback')) {
            Schema::create('feedback', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->uuid('session_id')->nullable()->index();
                $table->string('guest_name', 150)->nullable();
                $table->unsignedTinyInteger('overall_rating'); // 1-5
                $table->json('category_ratings')->nullable(); // food, service, ambiance, value, room, cleanliness
                $table->json('item_ratings')->nullable();
                $table->text('comment')->nullable();
                $table->boolean('would_recommend')->default(true);
                $table->text('staff_response')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->boolean('is_public')->default(false);
                $table->boolean('flagged_followup')->default(false);
                $table->timestamps();
                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('staff_leave_requests');
        Schema::dropIfExists('staff_attendance');
        Schema::dropIfExists('wastage_logs');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('ingredients');
    }
};
