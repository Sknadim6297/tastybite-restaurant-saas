<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_kitchens') && ! Schema::hasColumn('restaurant_kitchens', 'responsible_person')) {
            Schema::table('restaurant_kitchens', function (Blueprint $table): void {
                $table->string('responsible_person', 120)->nullable()->after('description');
            });
        }

        if (Schema::hasTable('kitchen_stock_assignments') && ! Schema::hasColumn('kitchen_stock_assignments', 'received_by')) {
            Schema::table('kitchen_stock_assignments', function (Blueprint $table): void {
                $table->string('received_by', 120)->nullable()->after('notes');
            });
        }

        if (Schema::hasTable('vendor_purchase_orders') && ! Schema::hasColumn('vendor_purchase_orders', 'is_direct_purchase')) {
            Schema::table('vendor_purchase_orders', function (Blueprint $table): void {
                $table->boolean('is_direct_purchase')->default(false)->after('status');
                $table->string('vendor_invoice_number', 80)->nullable()->after('is_direct_purchase');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('restaurant_kitchens') && Schema::hasColumn('restaurant_kitchens', 'responsible_person')) {
            Schema::table('restaurant_kitchens', function (Blueprint $table): void {
                $table->dropColumn('responsible_person');
            });
        }

        if (Schema::hasTable('kitchen_stock_assignments') && Schema::hasColumn('kitchen_stock_assignments', 'received_by')) {
            Schema::table('kitchen_stock_assignments', function (Blueprint $table): void {
                $table->dropColumn('received_by');
            });
        }

        if (Schema::hasTable('vendor_purchase_orders') && Schema::hasColumn('vendor_purchase_orders', 'is_direct_purchase')) {
            Schema::table('vendor_purchase_orders', function (Blueprint $table): void {
                $table->dropColumn(['is_direct_purchase', 'vendor_invoice_number']);
            });
        }
    }
};
