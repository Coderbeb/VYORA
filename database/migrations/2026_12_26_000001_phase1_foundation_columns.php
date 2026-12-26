<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend owners table (strictly additive & nullable/defaulted so live venues stay untouched)
        if (Schema::hasTable('owners')) {
            Schema::table('owners', function (Blueprint $table) {
                if (!Schema::hasColumn('owners', 'slug')) {
                    $table->string('slug', 120)->nullable()->unique();
                }
                if (!Schema::hasColumn('owners', 'description')) {
                    $table->text('description')->nullable();
                }
                if (!Schema::hasColumn('owners', 'cover_photos')) {
                    $table->json('cover_photos')->nullable();
                }
                if (!Schema::hasColumn('owners', 'year_established')) {
                    $table->unsignedSmallInteger('year_established')->nullable();
                }
                if (!Schema::hasColumn('owners', 'star_rating')) {
                    $table->unsignedTinyInteger('star_rating')->nullable();
                }
                if (!Schema::hasColumn('owners', 'cuisine_types')) {
                    $table->json('cuisine_types')->nullable();
                }
                if (!Schema::hasColumn('owners', 'city')) {
                    $table->string('city', 120)->nullable();
                }
                if (!Schema::hasColumn('owners', 'state')) {
                    $table->string('state', 120)->nullable();
                }
                if (!Schema::hasColumn('owners', 'country')) {
                    $table->string('country', 120)->nullable()->default('India');
                }
                if (!Schema::hasColumn('owners', 'pincode')) {
                    $table->string('pincode', 20)->nullable();
                }
                if (!Schema::hasColumn('owners', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable();
                }
                if (!Schema::hasColumn('owners', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable();
                }
                if (!Schema::hasColumn('owners', 'secondary_phone')) {
                    $table->string('secondary_phone', 50)->nullable();
                }
                if (!Schema::hasColumn('owners', 'website')) {
                    $table->string('website', 500)->nullable();
                }
                if (!Schema::hasColumn('owners', 'social_links')) {
                    $table->json('social_links')->nullable();
                }
                if (!Schema::hasColumn('owners', 'pan_number')) {
                    $table->string('pan_number', 32)->nullable();
                }
                if (!Schema::hasColumn('owners', 'trade_license')) {
                    $table->string('trade_license', 64)->nullable();
                }
                if (!Schema::hasColumn('owners', 'operating_hours')) {
                    $table->json('operating_hours')->nullable();
                }
                if (!Schema::hasColumn('owners', 'is_24_hours')) {
                    $table->boolean('is_24_hours')->default(false);
                }
                if (!Schema::hasColumn('owners', 'accepts_walkins')) {
                    $table->boolean('accepts_walkins')->default(true);
                }
                if (!Schema::hasColumn('owners', 'accepts_reservations')) {
                    $table->boolean('accepts_reservations')->default(false);
                }
                if (!Schema::hasColumn('owners', 'delivery_available')) {
                    $table->boolean('delivery_available')->default(false);
                }
                if (!Schema::hasColumn('owners', 'delivery_radius_km')) {
                    $table->decimal('delivery_radius_km', 6, 2)->nullable();
                }
                if (!Schema::hasColumn('owners', 'avg_cost_for_two')) {
                    $table->decimal('avg_cost_for_two', 10, 2)->nullable();
                }
                if (!Schema::hasColumn('owners', 'is_verified')) {
                    $table->boolean('is_verified')->default(false);
                }
                if (!Schema::hasColumn('owners', 'is_live')) {
                    $table->boolean('is_live')->default(true);
                }
                if (!Schema::hasColumn('owners', 'setup_completed')) {
                    $table->boolean('setup_completed')->default(true);
                }
                if (!Schema::hasColumn('owners', 'token_version')) {
                    $table->unsignedInteger('token_version')->default(1);
                }
                if (!Schema::hasColumn('owners', 'settings')) {
                    $table->json('settings')->nullable();
                }
            });
        }

        // 2. Extend staff_members table with HR/RBAC/session fields + SoftDeletes
        if (Schema::hasTable('staff_members')) {
            Schema::table('staff_members', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_members', 'department')) {
                    $table->string('department', 60)->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'profile_photo')) {
                    $table->text('profile_photo')->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'emergency_contact')) {
                    $table->string('emergency_contact', 150)->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'assigned_areas')) {
                    $table->json('assigned_areas')->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'shift_schedule')) {
                    $table->json('shift_schedule')->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'permissions_override')) {
                    $table->json('permissions_override')->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'joined_date')) {
                    $table->date('joined_date')->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'last_login')) {
                    $table->timestamp('last_login')->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'created_by')) {
                    $table->uuid('created_by')->nullable();
                }
                if (!Schema::hasColumn('staff_members', 'token_version')) {
                    $table->unsignedInteger('token_version')->default(1);
                }
                if (!Schema::hasColumn('staff_members', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        // 3. Add soft deletes across core domain tables (zero data loss)
        $softDeleteTables = [
            'menu_categories',
            'menu_items',
            'tables',
            'rooms',
            'room_categories',
            'guests',
            'bookings',
            'hotel_service_requests',
        ];

        foreach ($softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }
    }

    public function down(): void
    {
        $softDeleteTables = [
            'menu_categories',
            'menu_items',
            'tables',
            'rooms',
            'room_categories',
            'guests',
            'bookings',
            'hotel_service_requests',
        ];

        foreach ($softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }

        if (Schema::hasTable('staff_members')) {
            Schema::table('staff_members', function (Blueprint $table) {
                $cols = [
                    'department', 'profile_photo', 'emergency_contact', 'assigned_areas',
                    'shift_schedule', 'permissions_override', 'joined_date', 'last_login',
                    'created_by', 'token_version', 'deleted_at',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('staff_members', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('owners')) {
            Schema::table('owners', function (Blueprint $table) {
                $cols = [
                    'slug', 'description', 'cover_photos', 'year_established', 'star_rating',
                    'cuisine_types', 'city', 'state', 'country', 'pincode', 'latitude', 'longitude',
                    'secondary_phone', 'website', 'social_links', 'pan_number', 'trade_license',
                    'operating_hours', 'is_24_hours', 'accepts_walkins', 'accepts_reservations',
                    'delivery_available', 'delivery_radius_km', 'avg_cost_for_two', 'is_verified',
                    'is_live', 'setup_completed', 'token_version', 'settings',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('owners', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
