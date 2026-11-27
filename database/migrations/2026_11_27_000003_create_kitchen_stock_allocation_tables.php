<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inventory_locations') && ! Schema::hasColumn('inventory_locations', 'location_kind')) {
            Schema::table('inventory_locations', function (Blueprint $table): void {
                $table->string('location_kind', 16)->default('store')->after('status');
                $table->index(['restaurant_id', 'location_kind', 'status'], 'inventory_locations_rest_kind_status_idx');
            });
        }

        Schema::create('restaurant_kitchens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('code', 24);
            $table->text('description')->nullable();
            $table->foreignId('inventory_location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->string('status', 16)->default('active');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['restaurant_id', 'code'], 'restaurant_kitchens_rest_code_unique');
            $table->unique(['restaurant_id', 'name'], 'restaurant_kitchens_rest_name_unique');
            $table->unique(['inventory_location_id'], 'restaurant_kitchens_location_unique');
            $table->index(['restaurant_id', 'status', 'name'], 'restaurant_kitchens_rest_status_name_idx');
        });

        Schema::create('kitchen_stock_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('kitchen_id')->constrained('restaurant_kitchens')->restrictOnDelete();
            $table->foreignId('source_location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->foreignId('destination_location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->string('assignment_number', 32);
            $table->string('slip_number', 32);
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
            $table->unique(['restaurant_id', 'assignment_number'], 'kitchen_assign_rest_number_unique');
            $table->unique(['restaurant_id', 'slip_number'], 'kitchen_assign_rest_slip_unique');
            $table->unique(['restaurant_id', 'idempotency_key'], 'kitchen_assign_rest_idem_unique');
            $table->unique(['restaurant_id', 'reversal_idempotency_key'], 'kitchen_assign_rest_rev_idem_unique');
            $table->index(['restaurant_id', 'business_date', 'status'], 'kitchen_assign_rest_date_status_idx');
            $table->index(['restaurant_id', 'kitchen_id', 'business_date'], 'kitchen_assign_rest_kitchen_date_idx');
        });

        Schema::create('kitchen_stock_assignment_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('kitchen_stock_assignments')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('inventory_units')->restrictOnDelete();
            $table->decimal('quantity', 18, 6);
            $table->decimal('base_quantity', 18, 6);
            $table->decimal('available_quantity_snapshot', 18, 6)->nullable();
            $table->unsignedBigInteger('stock_transfer_id')->nullable();
            $table->unsignedBigInteger('reversal_stock_transfer_id')->nullable();
            $table->unsignedSmallInteger('line_no')->default(1);
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'assignment_id'], 'kitchen_assign_items_rest_assign_idx');
            $table->index(['restaurant_id', 'inventory_item_id'], 'kitchen_assign_items_rest_item_idx');
        });

        Schema::create('kitchen_stock_assignment_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('kitchen_stock_assignments')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_type', 32);
            $table->string('event', 40);
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->json('details')->nullable();
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['restaurant_id', 'assignment_id', 'occurred_at'], 'kitchen_assign_hist_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_stock_assignment_histories');
        Schema::dropIfExists('kitchen_stock_assignment_items');
        Schema::dropIfExists('kitchen_stock_assignments');
        Schema::dropIfExists('restaurant_kitchens');

        if (Schema::hasTable('inventory_locations') && Schema::hasColumn('inventory_locations', 'location_kind')) {
            Schema::table('inventory_locations', function (Blueprint $table): void {
                $table->dropIndex('inventory_locations_rest_kind_status_idx');
                $table->dropColumn('location_kind');
            });
        }
    }
};
