<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('permissions', 'permission_order')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->unsignedInteger('permission_order')->default(0)->after('show_in_menu');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('permissions', 'permission_order')) {
            Schema::table('permissions', function (Blueprint $table) {
                $table->dropColumn('permission_order');
            });
        }
    }
};
