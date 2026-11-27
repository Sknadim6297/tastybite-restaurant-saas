<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_daily_consumptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('kitchen_id')->constrained('restaurant_kitchens')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->string('consumption_number', 32);
            $table->date('business_date');
            $table->string('status', 16)->default('confirmed');
            $table->string('idempotency_key', 120);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->dateTime('reversed_at')->nullable();
            $table->string('reversal_reason', 2000)->nullable();
            $table->string('reversal_idempotency_key', 120)->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'consumption_number'], 'kdc_rest_number_unique');
            $table->unique(['restaurant_id', 'idempotency_key'], 'kdc_rest_idem_unique');
            $table->unique(['restaurant_id', 'reversal_idempotency_key'], 'kdc_rest_rev_idem_unique');
            $table->index(['restaurant_id', 'kitchen_id', 'business_date', 'status'], 'kdc_rest_kitchen_date_status_idx');
        });

        Schema::create('kitchen_daily_consumption_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('consumption_id')->constrained('kitchen_daily_consumptions')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('inventory_units')->restrictOnDelete();
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->decimal('quantity', 18, 6);
            $table->decimal('base_quantity', 18, 6);
            $table->decimal('available_quantity_snapshot', 18, 6)->nullable();
            $table->decimal('unit_cost', 18, 6)->default(0);
            $table->decimal('line_cost', 18, 6)->default(0);
            $table->unsignedBigInteger('movement_id')->nullable();
            $table->unsignedSmallInteger('line_no')->default(1);
            $table->string('remarks', 500)->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'consumption_id'], 'kdci_rest_consumption_idx');
        });

        Schema::create('kitchen_daily_consumption_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('consumption_id')->constrained('kitchen_daily_consumptions')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_type', 32);
            $table->string('event', 40);
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->json('details')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['restaurant_id', 'consumption_id', 'occurred_at'], 'kdch_lookup');
        });

        Schema::create('kitchen_stock_returns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('kitchen_id')->constrained('restaurant_kitchens')->restrictOnDelete();
            $table->foreignId('source_location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->foreignId('destination_location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->string('return_number', 32);
            $table->date('business_date');
            $table->string('status', 16)->default('confirmed');
            $table->string('idempotency_key', 120);
            $table->string('reason', 500)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('returned_by')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->dateTime('reversed_at')->nullable();
            $table->string('reversal_reason', 2000)->nullable();
            $table->string('reversal_idempotency_key', 120)->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'return_number'], 'ksr_rest_number_unique');
            $table->unique(['restaurant_id', 'idempotency_key'], 'ksr_rest_idem_unique');
            $table->unique(['restaurant_id', 'reversal_idempotency_key'], 'ksr_rest_rev_idem_unique');
            $table->index(['restaurant_id', 'kitchen_id', 'business_date', 'status'], 'ksr_rest_kitchen_date_status_idx');
        });

        Schema::create('kitchen_stock_return_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('return_id')->constrained('kitchen_stock_returns')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('inventory_units')->restrictOnDelete();
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->decimal('quantity', 18, 6);
            $table->decimal('base_quantity', 18, 6);
            $table->decimal('available_quantity_snapshot', 18, 6)->nullable();
            $table->unsignedBigInteger('stock_transfer_id')->nullable();
            $table->unsignedBigInteger('reversal_stock_transfer_id')->nullable();
            $table->unsignedSmallInteger('line_no')->default(1);
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'return_id'], 'ksri_rest_return_idx');
        });

        Schema::create('kitchen_stock_return_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('return_id')->constrained('kitchen_stock_returns')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_type', 32);
            $table->string('event', 40);
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->json('details')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['restaurant_id', 'return_id', 'occurred_at'], 'ksrh_lookup');
        });

        Schema::create('kitchen_wastage_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('kitchen_id')->constrained('restaurant_kitchens')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('inventory_units')->restrictOnDelete();
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->unsignedBigInteger('movement_id')->nullable();
            $table->string('wastage_number', 32);
            $table->date('business_date');
            $table->decimal('quantity', 18, 6);
            $table->decimal('base_quantity', 18, 6);
            $table->decimal('cost', 18, 6)->default(0);
            $table->string('reason', 40);
            $table->string('idempotency_key', 120);
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->dateTime('wasted_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'wastage_number'], 'kwr_rest_number_unique');
            $table->unique(['restaurant_id', 'idempotency_key'], 'kwr_rest_idem_unique');
            $table->index(['restaurant_id', 'kitchen_id', 'business_date'], 'kwr_rest_kitchen_date_idx');
        });

        Schema::create('kitchen_daily_closings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('kitchen_id')->constrained('restaurant_kitchens')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->string('closing_number', 32);
            $table->date('business_date');
            $table->string('status', 16)->default('draft');
            $table->string('idempotency_key', 120);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->unsignedBigInteger('reopened_by')->nullable();
            $table->dateTime('reopened_at')->nullable();
            $table->string('reopen_reason', 2000)->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'closing_number'], 'kcl_rest_number_unique');
            $table->unique(['restaurant_id', 'idempotency_key'], 'kcl_rest_idem_unique');
            $table->unique(['restaurant_id', 'kitchen_id', 'business_date'], 'kcl_rest_kitchen_date_unique');
            $table->index(['restaurant_id', 'status', 'business_date'], 'kcl_rest_status_date_idx');
        });

        Schema::create('kitchen_daily_closing_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('closing_id')->constrained('kitchen_daily_closings')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->decimal('opening_quantity', 18, 6)->default(0);
            $table->decimal('assigned_quantity', 18, 6)->default(0);
            $table->decimal('other_in_quantity', 18, 6)->default(0);
            $table->decimal('consumed_quantity', 18, 6)->default(0);
            $table->decimal('wastage_quantity', 18, 6)->default(0);
            $table->decimal('returned_quantity', 18, 6)->default(0);
            $table->decimal('other_out_quantity', 18, 6)->default(0);
            $table->decimal('adjustment_quantity', 18, 6)->default(0);
            $table->decimal('expected_closing_quantity', 18, 6)->default(0);
            $table->decimal('actual_closing_quantity', 18, 6)->default(0);
            $table->decimal('variance_quantity', 18, 6)->default(0);
            $table->decimal('unit_cost', 18, 6)->default(0);
            $table->decimal('closing_value', 18, 6)->default(0);
            $table->string('variance_reason', 500)->nullable();
            $table->unsignedBigInteger('adjustment_id')->nullable();
            $table->timestamps();
            $table->unique(['closing_id', 'inventory_item_id'], 'kcli_closing_item_unique');
            $table->index(['restaurant_id', 'closing_id'], 'kcli_rest_closing_idx');
        });

        Schema::create('kitchen_daily_closing_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('closing_id')->constrained('kitchen_daily_closings')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_type', 32);
            $table->string('event', 40);
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->json('details')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['restaurant_id', 'closing_id', 'occurred_at'], 'kclh_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_daily_closing_histories');
        Schema::dropIfExists('kitchen_daily_closing_items');
        Schema::dropIfExists('kitchen_daily_closings');
        Schema::dropIfExists('kitchen_wastage_records');
        Schema::dropIfExists('kitchen_stock_return_histories');
        Schema::dropIfExists('kitchen_stock_return_items');
        Schema::dropIfExists('kitchen_stock_returns');
        Schema::dropIfExists('kitchen_daily_consumption_histories');
        Schema::dropIfExists('kitchen_daily_consumption_items');
        Schema::dropIfExists('kitchen_daily_consumptions');
    }
};
