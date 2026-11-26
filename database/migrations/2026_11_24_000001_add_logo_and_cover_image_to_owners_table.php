<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $table->text('logo_url')->nullable()->after('restaurant_name');
            $table->text('cover_image_url')->nullable()->after('logo_url');
        });
    }

    public function down(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $table->dropColumn(['logo_url', 'cover_image_url']);
        });
    }
};
