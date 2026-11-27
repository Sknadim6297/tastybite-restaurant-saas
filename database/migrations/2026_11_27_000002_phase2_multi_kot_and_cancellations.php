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
            if (! Schema::hasColumn('restaurant_pos_kots', 'kot_sequence')) {
                $table->unsignedSmallInteger('kot_sequence')->default(1);
            }
            if (! Schema::hasColumn('restaurant_pos_kots', 'kot_type')) {
                $table->string('kot_type', 16)->default('standard');
            }
            if (! Schema::hasColumn('restaurant_pos_kots', 'submission_idempotency_key')) {
                $table->string('submission_idempotency_key', 120)->nullable();
            }
        });

        $indexNames = $this->indexNames('restaurant_pos_kots');

        // Create the replacement unique first so MySQL FKs on pos_order_id still have an index,
        // then drop the old one-order-one-kot unique.
        if (! in_array('pos_kots_order_sequence_unique', $indexNames, true)) {
            Schema::table('restaurant_pos_kots', function (Blueprint $table): void {
                $table->unique(['pos_order_id', 'kot_sequence'], 'pos_kots_order_sequence_unique');
            });
            $indexNames[] = 'pos_kots_order_sequence_unique';
        }

        if (in_array('pos_kots_order_unique', $indexNames, true)) {
            Schema::table('restaurant_pos_kots', function (Blueprint $table): void {
                $table->dropUnique('pos_kots_order_unique');
            });
        }

        if (! in_array('pos_kots_rest_submission_unique', $indexNames, true)) {
            Schema::table('restaurant_pos_kots', function (Blueprint $table): void {
                $table->unique(['restaurant_id', 'submission_idempotency_key'], 'pos_kots_rest_submission_unique');
            });
        }

        if (! Schema::hasTable('restaurant_pos_kot_items')) {
            Schema::create('restaurant_pos_kot_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
                $table->foreignId('pos_kot_id')->constrained('restaurant_pos_kots')->restrictOnDelete();
                $table->foreignId('pos_order_item_id')->nullable()->constrained('restaurant_pos_order_items')->nullOnDelete();
                $table->foreignId('menu_item_id')->nullable()->constrained('restaurant_menu_items')->nullOnDelete();
                $table->string('item_name');
                $table->unsignedInteger('quantity');
                $table->unsignedInteger('cancelled_quantity')->default(0);
                $table->string('special_instructions', 200)->nullable();
                $table->string('line_status', 24)->default('active');
                $table->timestamps();
                $table->index(['restaurant_id', 'pos_kot_id'], 'pos_kot_items_rest_kot_idx');
                $table->index(['restaurant_id', 'pos_order_item_id'], 'pos_kot_items_rest_order_item_idx');
            });
        }

        if (! Schema::hasTable('restaurant_pos_kot_item_cancellations')) {
            Schema::create('restaurant_pos_kot_item_cancellations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('restaurant_id')->constrained()->restrictOnDelete();
                $table->foreignId('pos_kot_id')->constrained('restaurant_pos_kots')->restrictOnDelete();
                $table->foreignId('pos_kot_item_id')->constrained('restaurant_pos_kot_items')->restrictOnDelete();
                $table->foreignId('pos_order_item_id')->nullable()->constrained('restaurant_pos_order_items')->nullOnDelete();
                $table->unsignedInteger('quantity');
                $table->string('reason', 2000);
                $table->string('kitchen_status_at_cancel', 24);
                $table->boolean('after_preparation')->default(false);
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_type', 32);
                $table->dateTime('cancelled_at');
                $table->timestamps();
                $table->index(['restaurant_id', 'pos_kot_id'], 'pos_kot_cancel_rest_kot_idx');
            });
        }

        $kots = DB::table('restaurant_pos_kots')->orderBy('id')->get();
        foreach ($kots as $kot) {
            $needsBackfill = empty($kot->submission_idempotency_key)
                || (int) ($kot->kot_sequence ?? 0) < 1
                || empty($kot->kot_type);

            if ($needsBackfill) {
                DB::table('restaurant_pos_kots')->where('id', $kot->id)->update([
                    'kot_sequence' => max(1, (int) ($kot->kot_sequence ?? 1)),
                    'kot_type' => $kot->kot_type ?: 'standard',
                    'submission_idempotency_key' => $kot->submission_idempotency_key ?: 'legacy-kot:'.$kot->id,
                    'updated_at' => now(),
                ]);
            }

            $existingItems = (int) DB::table('restaurant_pos_kot_items')->where('pos_kot_id', $kot->id)->count();
            if ($existingItems > 0) {
                continue;
            }

            $items = json_decode((string) $kot->items, true);
            if (! is_array($items)) {
                continue;
            }

            $orderItems = DB::table('restaurant_pos_order_items')
                ->where('pos_order_id', $kot->pos_order_id)
                ->get()
                ->keyBy('item_name');

            foreach ($items as $line) {
                $name = (string) ($line['name'] ?? 'Item');
                $orderItem = $orderItems->get($name);
                DB::table('restaurant_pos_kot_items')->insert([
                    'restaurant_id' => $kot->restaurant_id,
                    'pos_kot_id' => $kot->id,
                    'pos_order_item_id' => $orderItem->id ?? null,
                    'menu_item_id' => $orderItem->menu_item_id ?? null,
                    'item_name' => $name,
                    'quantity' => (int) ($line['quantity'] ?? 0),
                    'cancelled_quantity' => 0,
                    'special_instructions' => $line['instructions'] ?? null,
                    'line_status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_pos_kot_item_cancellations');
        Schema::dropIfExists('restaurant_pos_kot_items');

        $indexNames = $this->indexNames('restaurant_pos_kots');

        Schema::table('restaurant_pos_kots', function (Blueprint $table) use ($indexNames): void {
            if (in_array('pos_kots_order_sequence_unique', $indexNames, true)) {
                $table->dropUnique('pos_kots_order_sequence_unique');
            }
            if (in_array('pos_kots_rest_submission_unique', $indexNames, true)) {
                $table->dropUnique('pos_kots_rest_submission_unique');
            }
            if (! in_array('pos_kots_order_unique', $indexNames, true)) {
                $table->unique('pos_order_id', 'pos_kots_order_unique');
            }
            $drop = [];
            if (Schema::hasColumn('restaurant_pos_kots', 'kot_sequence')) {
                $drop[] = 'kot_sequence';
            }
            if (Schema::hasColumn('restaurant_pos_kots', 'kot_type')) {
                $drop[] = 'kot_type';
            }
            if (Schema::hasColumn('restaurant_pos_kots', 'submission_idempotency_key')) {
                $drop[] = 'submission_idempotency_key';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }

    /**
     * @return array<int, string>
     */
    private function indexNames(string $table): array
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return collect(DB::select("PRAGMA index_list('{$table}')"))
                ->pluck('name')
                ->map(fn ($name): string => (string) $name)
                ->unique()
                ->values()
                ->all();
        }

        if ($driver === 'pgsql') {
            return collect(DB::select(
                'SELECT indexname AS name FROM pg_indexes WHERE tablename = ? AND schemaname = current_schema()',
                [$table],
            ))->pluck('name')->map(fn ($name): string => (string) $name)->unique()->values()->all();
        }

        return collect(DB::select("SHOW INDEX FROM {$table}"))
            ->pluck('Key_name')
            ->map(fn ($name): string => (string) $name)
            ->unique()
            ->values()
            ->all();
    }
};
