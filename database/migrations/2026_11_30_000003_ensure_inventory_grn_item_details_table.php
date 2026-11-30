<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Repair schema drift: migration 2026_10_22_000003 may be marked Ran
     * while inventory_grn_item_details was never created on some databases.
     */
    public function up(): void
    {
        if (Schema::hasTable('inventory_grn_item_details')) {
            return;
        }

        if (! Schema::hasTable('vendor_goods_receipt_items')) {
            return;
        }

        Schema::create('inventory_grn_item_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('receipt_item_id')->unique()->constrained('vendor_goods_receipt_items')->restrictOnDelete();
            $table->string('batch_number', 80)->nullable();
            $table->date('manufactured_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Intentionally empty — do not drop stock-related tables.
    }
};
