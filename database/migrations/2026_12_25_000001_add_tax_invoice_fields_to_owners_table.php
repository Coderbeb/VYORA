<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            if (!Schema::hasColumn('owners', 'gstin')) {
                $table->string('gstin', 32)->nullable()->after('upi_id');
            }
            if (!Schema::hasColumn('owners', 'fssai_number')) {
                $table->string('fssai_number', 32)->nullable()->after('gstin');
            }
            if (!Schema::hasColumn('owners', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(0)->after('fssai_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $dropCols = [];
            if (Schema::hasColumn('owners', 'gstin')) {
                $dropCols[] = 'gstin';
            }
            if (Schema::hasColumn('owners', 'fssai_number')) {
                $dropCols[] = 'fssai_number';
            }
            if (Schema::hasColumn('owners', 'tax_rate')) {
                $dropCols[] = 'tax_rate';
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
