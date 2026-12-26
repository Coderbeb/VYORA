<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menus')) {
            Schema::create('menus', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('name', 120);
                $table->string('menu_type', 30)->default('food'); // food, beverages, services
                $table->json('available_days')->nullable();
                $table->string('available_from', 10)->nullable();
                $table->string('available_until', 10)->nullable();
                $table->date('seasonal_from')->nullable();
                $table->date('seasonal_until')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->softDeletes();
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('combos')) {
            Schema::create('combos', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('owner_id')->index();
                $table->string('name', 150);
                $table->text('description')->nullable();
                $table->text('image_url')->nullable();
                $table->decimal('combo_price', 10, 2);
                $table->decimal('original_price', 10, 2)->default(0);
                $table->json('available_days')->nullable();
                $table->string('available_from', 10)->nullable();
                $table->string('available_until', 10)->nullable();
                $table->boolean('is_active')->default(true);
                $table->softDeletes();
                $table->timestamps();

                $table->foreign('owner_id')->references('id')->on('owners')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('combo_items')) {
            Schema::create('combo_items', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('combo_id')->index();
                $table->uuid('menu_item_id')->index();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();

                $table->foreign('combo_id')->references('id')->on('combos')->onDelete('cascade');
                $table->foreign('menu_item_id')->references('id')->on('menu_items')->onDelete('cascade');
            });
        }

        if (Schema::hasTable('menu_categories')) {
            Schema::table('menu_categories', function (Blueprint $table) {
                if (!Schema::hasColumn('menu_categories', 'parent_id')) {
                    $table->uuid('parent_id')->nullable();
                }
                if (!Schema::hasColumn('menu_categories', 'image_url')) {
                    $table->text('image_url')->nullable();
                }
                if (!Schema::hasColumn('menu_categories', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
            });
        }

        if (Schema::hasTable('menu_items')) {
            Schema::table('menu_items', function (Blueprint $table) {
                $cols = [
                    'menu_id' => fn () => $table->uuid('menu_id')->nullable()->index(),
                    'item_code' => fn () => $table->string('item_code', 40)->nullable(),
                    'long_description' => fn () => $table->text('long_description')->nullable(),
                    'photos' => fn () => $table->json('photos')->nullable(),
                    'sort_order' => fn () => $table->integer('sort_order')->default(0),
                    'compare_price' => fn () => $table->decimal('compare_price', 10, 2)->nullable(),
                    'tax_included' => fn () => $table->boolean('tax_included')->default(false),
                    'tax_category' => fn () => $table->string('tax_category', 50)->nullable(),
                    'pricing_variants' => fn () => $table->json('pricing_variants')->nullable(),
                    'food_type' => fn () => $table->string('food_type', 20)->default('veg'),
                    'is_jain' => fn () => $table->boolean('is_jain')->default(false),
                    'is_halal' => fn () => $table->boolean('is_halal')->default(false),
                    'is_gluten_free' => fn () => $table->boolean('is_gluten_free')->default(false),
                    'allergens' => fn () => $table->json('allergens')->nullable(),
                    'calories' => fn () => $table->unsignedInteger('calories')->nullable(),
                    'nutritional_info' => fn () => $table->json('nutritional_info')->nullable(),
                    'kitchen_station' => fn () => $table->string('kitchen_station', 50)->default('main_kitchen'),
                    'is_pre_made' => fn () => $table->boolean('is_pre_made')->default(false),
                    'spice_levels_available' => fn () => $table->json('spice_levels_available')->nullable(),
                    'available_quantity' => fn () => $table->integer('available_quantity')->nullable(),
                    'available_days' => fn () => $table->json('available_days')->nullable(),
                    'available_from' => fn () => $table->string('available_from', 10)->nullable(),
                    'available_until' => fn () => $table->string('available_until', 10)->nullable(),
                    'tags' => fn () => $table->json('tags')->nullable(),
                    'is_service' => fn () => $table->boolean('is_service')->default(false),
                    'service_type' => fn () => $table->string('service_type', 30)->nullable(),
                    'requires_scheduling' => fn () => $table->boolean('requires_scheduling')->default(false),
                    'service_duration_minutes' => fn () => $table->unsignedInteger('service_duration_minutes')->nullable(),
                    'service_location' => fn () => $table->string('service_location', 30)->nullable(),
                    'total_orders' => fn () => $table->unsignedInteger('total_orders')->default(0),
                ];
                foreach ($cols as $name => $add) {
                    if (!Schema::hasColumn('menu_items', $name)) {
                        $add();
                    }
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $cols = [
                    'order_number' => fn () => $table->string('order_number', 40)->nullable(),
                    'priority' => fn () => $table->string('priority', 20)->default('normal'),
                    'scheduled_for' => fn () => $table->timestamp('scheduled_for')->nullable(),
                    'delivery_type' => fn () => $table->string('delivery_type', 30)->nullable(),
                    'delivery_charge' => fn () => $table->decimal('delivery_charge', 10, 2)->default(0),
                    'packaging_required' => fn () => $table->boolean('packaging_required')->default(false),
                    'cancelled_by' => fn () => $table->string('cancelled_by', 20)->nullable(),
                    'staff_notes' => fn () => $table->text('staff_notes')->nullable(),
                    'confirmed_at' => fn () => $table->timestamp('confirmed_at')->nullable(),
                    'preparing_at' => fn () => $table->timestamp('preparing_at')->nullable(),
                    'ready_at' => fn () => $table->timestamp('ready_at')->nullable(),
                    'delivered_at' => fn () => $table->timestamp('delivered_at')->nullable(),
                    'cancelled_at' => fn () => $table->timestamp('cancelled_at')->nullable(),
                ];
                foreach ($cols as $name => $add) {
                    if (!Schema::hasColumn('orders', $name)) {
                        $add();
                    }
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('order_items', 'item_status')) {
                    $table->string('item_status', 20)->default('pending');
                }
                if (!Schema::hasColumn('order_items', 'kitchen_station')) {
                    $table->string('kitchen_station', 50)->nullable();
                }
                if (!Schema::hasColumn('order_items', 'spice_level')) {
                    $table->string('spice_level', 30)->nullable();
                }
                if (!Schema::hasColumn('order_items', 'cancelled_reason')) {
                    $table->text('cancelled_reason')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_items');
        Schema::dropIfExists('combos');
        Schema::dropIfExists('menus');
    }
};
