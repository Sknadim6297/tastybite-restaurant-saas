<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_bills', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendor_bills', 'payment_terms')) {
                $table->string('payment_terms', 120)->nullable()->after('due_date');
            }
            if (! Schema::hasColumn('vendor_bills', 'additional_charges')) {
                $table->decimal('additional_charges', 12, 2)->default(0)->after('tax_amount');
            }
            if (! Schema::hasColumn('vendor_bills', 'idempotency_key')) {
                $table->string('idempotency_key', 120)->nullable()->after('notes');
            }
        });

        Schema::table('vendor_bills', function (Blueprint $table): void {
            $sm = Schema::getConnection()->getSchemaBuilder();
            $indexes = collect($sm->getIndexes('vendor_bills'))->pluck('name')->all();
            if (! in_array('vendor_bills_rest_idem_unique', $indexes, true)) {
                $table->unique(['restaurant_id', 'idempotency_key'], 'vendor_bills_rest_idem_unique');
            }
        });

        Schema::table('vendor_bill_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendor_bill_items', 'goods_receipt_item_id')) {
                $table->foreignId('goods_receipt_item_id')->nullable()
                    ->constrained('vendor_goods_receipt_items')->restrictOnDelete();
            }
            if (! Schema::hasColumn('vendor_bill_items', 'purchase_order_item_id')) {
                $table->foreignId('purchase_order_item_id')->nullable()
                    ->constrained('vendor_purchase_order_items')->restrictOnDelete();
            }
        });

        Schema::table('vendor_bill_items', function (Blueprint $table): void {
            $indexes = collect(Schema::getConnection()->getSchemaBuilder()->getIndexes('vendor_bill_items'))
                ->pluck('name')->all();
            if (! in_array('vendor_bill_items_grn_line_unique', $indexes, true)) {
                $table->unique(['restaurant_id', 'goods_receipt_item_id'], 'vendor_bill_items_grn_line_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vendor_bill_items', function (Blueprint $table): void {
            $indexes = collect(Schema::getConnection()->getSchemaBuilder()->getIndexes('vendor_bill_items'))
                ->pluck('name')->all();
            if (in_array('vendor_bill_items_grn_line_unique', $indexes, true)) {
                $table->dropUnique('vendor_bill_items_grn_line_unique');
            }
            if (Schema::hasColumn('vendor_bill_items', 'goods_receipt_item_id')) {
                $table->dropConstrainedForeignId('goods_receipt_item_id');
            }
            if (Schema::hasColumn('vendor_bill_items', 'purchase_order_item_id')) {
                $table->dropConstrainedForeignId('purchase_order_item_id');
            }
        });

        Schema::table('vendor_bills', function (Blueprint $table): void {
            $indexes = collect(Schema::getConnection()->getSchemaBuilder()->getIndexes('vendor_bills'))
                ->pluck('name')->all();
            if (in_array('vendor_bills_rest_idem_unique', $indexes, true)) {
                $table->dropUnique('vendor_bills_rest_idem_unique');
            }
            foreach (['idempotency_key', 'additional_charges', 'payment_terms'] as $column) {
                if (Schema::hasColumn('vendor_bills', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
