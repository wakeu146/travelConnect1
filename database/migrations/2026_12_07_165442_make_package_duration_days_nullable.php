<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table): void {
            $table->unsignedInteger('duration_days')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('packages')->whereNull('duration_days')->update(['duration_days' => 1]);

        Schema::table('packages', function (Blueprint $table): void {
            $table->unsignedInteger('duration_days')->default(1)->nullable(false)->change();
        });
    }
};
