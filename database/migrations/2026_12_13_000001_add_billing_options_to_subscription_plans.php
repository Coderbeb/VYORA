<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscription_plans')) {
            return;
        }

        Schema::table('subscription_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('subscription_plans', 'half_yearly_price')) {
                $table->decimal('half_yearly_price', 10, 2)->nullable()->after('price');
            }
            if (!Schema::hasColumn('subscription_plans', 'allow_monthly')) {
                $table->boolean('allow_monthly')->default(true)->after('half_yearly_price');
            }
            if (!Schema::hasColumn('subscription_plans', 'allow_half_yearly')) {
                $table->boolean('allow_half_yearly')->default(true)->after('allow_monthly');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('subscription_plans')) {
            return;
        }

        Schema::table('subscription_plans', function (Blueprint $table) {
            $cols = [];
            foreach (['half_yearly_price', 'allow_monthly', 'allow_half_yearly'] as $col) {
                if (Schema::hasColumn('subscription_plans', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
