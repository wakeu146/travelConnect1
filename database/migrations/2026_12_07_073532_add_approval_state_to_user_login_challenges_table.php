<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('user_login_challenges', function (Blueprint $table): void {
            $table->char('session_hash', 64)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->index('session_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_login_challenges', function (Blueprint $table): void {
            $table->dropIndex(['session_hash']);
            $table->dropColumn(['session_hash', 'approved_at']);
        });
    }
};
