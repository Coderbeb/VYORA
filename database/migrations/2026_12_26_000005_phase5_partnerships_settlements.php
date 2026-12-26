<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hotel_partnerships')) {
            Schema::create('hotel_partnerships', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('hotel_id')->index();
                $table->uuid('restaurant_id')->index();
                $table->string('status', 30)->default('pending')->index(); // pending, active, paused, rejected, terminated
                $table->string('billing_mode', 20)->default('direct'); // folio, direct
                $table->decimal('commission_percentage', 5, 2)->default(0);
                $table->string('delivery_arrangement', 40)->default('restaurant_delivers_lobby');
                $table->decimal('delivery_charge_amount', 10, 2)->default(0);
                $table->string('delivery_charge_bearer', 20)->default('guest'); // guest, hotel, restaurant, split
                $table->decimal('min_order_value', 10, 2)->default(0);
                $table->unsignedInteger('max_delivery_time_minutes')->default(45);
                $table->json('operating_hours')->nullable();
                $table->boolean('special_pricing')->default(false);
                $table->string('share_type', 20)->default('full_menu'); // full_menu, selected_items
                $table->json('shared_menu_items')->nullable();
                $table->json('hotel_curated_items')->nullable();
                $table->string('settlement_frequency', 20)->default('weekly'); // daily, weekly, monthly
                $table->string('initiated_by', 20)->default('hotel');
                $table->text('request_message')->nullable();
                $table->text('rejected_reason')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->json('counter_terms')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('paused_at')->nullable();
                $table->text('paused_reason')->nullable();
                $table->timestamp('terminated_at')->nullable();
                $table->text('terminated_reason')->nullable();
                $table->string('terminated_by', 20)->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['hotel_id', 'restaurant_id'], 'uniq_hotel_rest_partnership');
                $table->foreign('hotel_id')->references('id')->on('owners')->onDelete('cascade');
                $table->foreign('restaurant_id')->references('id')->on('owners')->onDelete('cascade');
            });

            // Non-destructively migrate existing active legacy links as status='active' (zero data loss!)
            if (Schema::hasTable('hotel_partner_restaurants')) {
                $existing = DB::table('hotel_partner_restaurants')->where('is_active', true)->get();
                foreach ($existing as $row) {
                    $already = DB::table('hotel_partnerships')
                        ->where('hotel_id', $row->hotel_id)
                        ->where('restaurant_id', $row->restaurant_id)
                        ->exists();
                    if (!$already) {
                        DB::table('hotel_partnerships')->insert([
                            'id' => (string) Str::uuid(),
                            'hotel_id' => $row->hotel_id,
                            'restaurant_id' => $row->restaurant_id,
                            'status' => 'active',
                            'billing_mode' => 'direct',
                            'initiated_by' => 'hotel',
                            'accepted_at' => $row->created_at ?? now(),
                            'created_at' => $row->created_at ?? now(),
                            'updated_at' => $row->updated_at ?? now(),
                        ]);
                    }
                }
            }
        }

        if (!Schema::hasTable('partner_settlements')) {
            Schema::create('partner_settlements', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('partnership_id')->index();
                $table->uuid('hotel_id')->index();
                $table->uuid('restaurant_id')->index();
                $table->date('period_start');
                $table->date('period_end');
                $table->unsignedInteger('total_orders')->default(0);
                $table->decimal('gross_amount', 12, 2)->default(0);
                $table->decimal('commission_percentage', 5, 2)->default(0);
                $table->decimal('commission_amount', 12, 2)->default(0);
                $table->decimal('delivery_charges', 12, 2)->default(0);
                $table->decimal('disputed_amount', 12, 2)->default(0);
                $table->decimal('net_payable', 12, 2)->default(0);
                $table->string('status', 20)->default('pending'); // pending, settled
                $table->string('payment_reference', 191)->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->uuid('settled_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('partnership_id')->references('id')->on('hotel_partnerships')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('partner_disputes')) {
            Schema::create('partner_disputes', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('partnership_id')->index();
                $table->uuid('order_id')->nullable()->index();
                $table->uuid('raised_by_owner_id')->index();
                $table->text('reason');
                $table->text('evidence_notes')->nullable();
                $table->decimal('disputed_amount', 12, 2)->default(0);
                $table->string('status', 30)->default('open'); // open, resolved_refund, resolved_upheld, dismissed
                $table->text('resolution_notes')->nullable();
                $table->uuid('resolved_by')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->foreign('partnership_id')->references('id')->on('hotel_partnerships')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_disputes');
        Schema::dropIfExists('partner_settlements');
        Schema::dropIfExists('hotel_partnerships');
    }
};
