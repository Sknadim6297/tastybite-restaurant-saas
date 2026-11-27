<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('restaurants', 'receipt_paper_mm')) {
            Schema::table('restaurants', function (Blueprint $table): void {
                $table->unsignedTinyInteger('receipt_paper_mm')->default(80)->after('logo_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('restaurants', 'receipt_paper_mm')) {
            Schema::table('restaurants', function (Blueprint $table): void {
                $table->dropColumn('receipt_paper_mm');
            });
        }
    }
};
