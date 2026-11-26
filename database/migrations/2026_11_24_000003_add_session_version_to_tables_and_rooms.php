<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tables') && !Schema::hasColumn('tables', 'session_version')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->unsignedInteger('session_version')->default(1)->after('is_active');
            });
        }

        if (Schema::hasTable('rooms') && !Schema::hasColumn('rooms', 'session_version')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->unsignedInteger('session_version')->default(1)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tables') && Schema::hasColumn('tables', 'session_version')) {
            Schema::table('tables', function (Blueprint $table) {
                $table->dropColumn('session_version');
            });
        }

        if (Schema::hasTable('rooms') && Schema::hasColumn('rooms', 'session_version')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->dropColumn('session_version');
            });
        }
    }
};
