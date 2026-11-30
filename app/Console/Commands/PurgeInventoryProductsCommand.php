<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeInventoryProductsCommand extends Command
{
    protected $signature = 'inventory:purge-products
                            {--force : Run without confirmation}
                            {--with-categories : Also delete inventory categories}
                            {--with-units : Also delete inventory units and conversions}
                            {--with-locations : Also delete inventory locations (keeps kitchens mapped null)}';

    protected $description = 'Remove all inventory products and related stock/kitchen/procurement history. Keeps admin, restaurants, menu, and vendors.';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This will permanently delete ALL inventory items and related stock history. Continue?')) {
            $this->warn('Cancelled.');

            return self::FAILURE;
        }

        $counts = [];

        DB::transaction(function () use (&$counts): void {
            // Disable FK checks for MySQL bulk cleanup of interdependent inventory tables.
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            $tablesInOrder = [
                // Kitchen daily ops
                'kitchen_daily_closing_histories',
                'kitchen_daily_closing_items',
                'kitchen_daily_closings',
                'kitchen_wastage_records',
                'kitchen_stock_return_histories',
                'kitchen_stock_return_items',
                'kitchen_stock_returns',
                'kitchen_daily_consumption_histories',
                'kitchen_daily_consumption_items',
                'kitchen_daily_consumptions',
                'kitchen_stock_assignment_histories',
                'kitchen_stock_assignment_items',
                'kitchen_stock_assignments',

                // Inventory ledger / stock
                'inventory_stock_count_items',
                'inventory_stock_counts',
                'inventory_stock_transfers',
                'inventory_adjustments',
                'inventory_wastage_records',
                'inventory_movements',
                'inventory_item_batches',
                'inventory_stock_balances',
                'inventory_grn_item_details',
                'inventory_vendor_item_mappings',

                // Recipes linked to inventory items
                'menu_recipe_ingredients',
                'menu_recipes',

                // Vendor procurement documents (vendors master kept)
                'vendor_payment_allocations',
                'vendor_payments',
                'vendor_bill_items',
                'vendor_bills',
                'vendor_financial_adjustments',
                'vendor_goods_receipt_items',
                'vendor_goods_receipts',
                'vendor_purchase_order_items',
                'vendor_purchase_orders',

                // Inventory products
                'inventory_items',
            ];

            foreach ($tablesInOrder as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $before = (int) DB::table($table)->count();
                DB::table($table)->delete();
                $counts[$table] = $before;
            }

            if ($this->option('with-categories') && Schema::hasTable('inventory_categories')) {
                $counts['inventory_categories'] = (int) DB::table('inventory_categories')->count();
                DB::table('inventory_categories')->delete();
            }

            if ($this->option('with-units')) {
                if (Schema::hasTable('inventory_unit_conversions')) {
                    $counts['inventory_unit_conversions'] = (int) DB::table('inventory_unit_conversions')->count();
                    DB::table('inventory_unit_conversions')->delete();
                }
                if (Schema::hasTable('inventory_units')) {
                    $counts['inventory_units'] = (int) DB::table('inventory_units')->count();
                    DB::table('inventory_units')->delete();
                }
            }

            if ($this->option('with-locations') && Schema::hasTable('inventory_locations')) {
                if (Schema::hasTable('restaurant_kitchens')) {
                    DB::table('restaurant_kitchens')->update(['inventory_location_id' => null]);
                }
                if (Schema::hasTable('inventory_settings')) {
                    DB::table('inventory_settings')->update(['default_location_id' => null]);
                }
                $counts['inventory_locations'] = (int) DB::table('inventory_locations')->count();
                DB::table('inventory_locations')->delete();
            }

            // Clear POS ingredient links to inventory if present.
            if (Schema::hasTable('restaurant_pos_order_item_ingredients')) {
                $counts['restaurant_pos_order_item_ingredients'] = (int) DB::table('restaurant_pos_order_item_ingredients')->count();
                DB::table('restaurant_pos_order_item_ingredients')->delete();
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        });

        $this->info('Inventory products and related history purged.');
        $this->table(['Table', 'Rows removed'], collect($counts)->map(fn ($n, $t) => [$t, $n])->values()->all());
        $this->line('Kept: super_admins, restaurants, users, subscriptions, menu categories/products, vendors, kitchens, tables, POS orders.');

        return self::SUCCESS;
    }
}
