<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_settings')) {
            return;
        }

        if (! Schema::hasColumn('inventory_settings', 'default_kitchen_id')) {
            Schema::table('inventory_settings', function (Blueprint $table): void {
                $table->unsignedBigInteger('default_kitchen_id')->nullable()->after('default_location_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inventory_settings') && Schema::hasColumn('inventory_settings', 'default_kitchen_id')) {
            Schema::table('inventory_settings', function (Blueprint $table): void {
                $table->dropColumn('default_kitchen_id');
            });
        }
    }
};
