<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_pos_kots', function (Blueprint $table): void {
            $table->string('kitchen_status', 24)->default('pending')->after('table_number');
            $table->dateTime('accepted_at')->nullable()->after('kitchen_status');
            $table->dateTime('preparing_at')->nullable()->after('accepted_at');
            $table->dateTime('ready_at')->nullable()->after('preparing_at');
            $table->dateTime('served_at')->nullable()->after('ready_at');
            $table->dateTime('dispatched_at')->nullable()->after('served_at');
            $table->dateTime('cancelled_at')->nullable()->after('dispatched_at');
            $table->index(['restaurant_id', 'kitchen_status'], 'pos_kots_rest_kitchen_status_index');
        });

        Schema::create('restaurant_pos_kot_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
            $table->foreignId('pos_kot_id')->constrained('restaurant_pos_kots')->restrictOnDelete();
            $table->foreignId('pos_order_id')->constrained('restaurant_pos_orders')->restrictOnDelete();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_type', 32);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->string('reason', 2000)->nullable();
            $table->dateTime('changed_at');
            $table->timestamps();
            $table->index(['restaurant_id', 'pos_kot_id', 'changed_at'], 'pos_kot_status_hist_lookup');
        });

        $rows = DB::table('restaurant_pos_kots as kots')
            ->join('restaurant_pos_orders as orders', 'orders.id', '=', 'kots.pos_order_id')
            ->select('kots.id', 'orders.fulfillment_status', 'orders.status as order_status', 'orders.cancelled_at')
            ->get();
        $fulfillmentMap = [
            'pending' => 'pending',
            'kot' => 'pending',
            'held' => 'pending',
            'resumed' => 'pending',
            'confirmed' => 'accepted',
            'preparing' => 'preparing',
            'ready' => 'ready',
            'served' => 'served',
            'dispatched' => 'dispatched',
            'completed' => 'served',
            'cancelled' => 'cancelled',
        ];
        foreach ($rows as $row) {
            $status = ($row->order_status === 'cancelled' || $row->cancelled_at)
                ? 'cancelled'
                : ($fulfillmentMap[(string) $row->fulfillment_status] ?? 'pending');
            DB::table('restaurant_pos_kots')->where('id', $row->id)->update([
                'kitchen_status' => $status,
                'cancelled_at' => $status === 'cancelled' ? ($row->cancelled_at ?? now()) : null,
                'updated_at' => now(),
            ]);
        }

        DB::table('saas_features')->where('code', 'kitchen')->update([
            'name' => 'Kitchen / KOT',
            'description' => 'Kitchen display and KOT lifecycle management.',
            'implemented' => true,
            'is_enabled' => true,
            'updated_at' => now(),
        ]);

        $kitchenFeatureId = DB::table('saas_features')->where('code', 'kitchen')->value('id');
        $posFeatureId = DB::table('saas_features')->where('code', 'pos')->value('id');
        if ($kitchenFeatureId && $posFeatureId) {
            $planIds = DB::table('subscription_plan_features')
                ->where('saas_feature_id', $posFeatureId)
                ->where('is_enabled', true)
                ->pluck('subscription_plan_id');
            foreach ($planIds as $planId) {
                $exists = DB::table('subscription_plan_features')
                    ->where('subscription_plan_id', $planId)
                    ->where('saas_feature_id', $kitchenFeatureId)
                    ->exists();
                if ($exists) {
                    DB::table('subscription_plan_features')
                        ->where('subscription_plan_id', $planId)
                        ->where('saas_feature_id', $kitchenFeatureId)
                        ->update(['is_enabled' => true, 'updated_at' => now()]);
                } else {
                    DB::table('subscription_plan_features')->insert([
                        'subscription_plan_id' => $planId,
                        'saas_feature_id' => $kitchenFeatureId,
                        'is_enabled' => true,
                        'limit_value' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_pos_kot_status_histories');
        Schema::table('restaurant_pos_kots', function (Blueprint $table): void {
            $table->dropIndex('pos_kots_rest_kitchen_status_index');
            $table->dropColumn([
                'kitchen_status',
                'accepted_at',
                'preparing_at',
                'ready_at',
                'served_at',
                'dispatched_at',
                'cancelled_at',
            ]);
        });
        DB::table('saas_features')->where('code', 'kitchen')->update([
            'description' => 'Kitchen and KOT workflows are not implemented yet.',
            'implemented' => false,
            'is_enabled' => false,
            'updated_at' => now(),
        ]);
    }
};
