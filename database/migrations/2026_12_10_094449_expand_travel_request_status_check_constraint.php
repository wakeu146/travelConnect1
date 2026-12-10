<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE travel_requests DROP CONSTRAINT IF EXISTS travel_requests_status_check');
        DB::statement(
            "ALTER TABLE travel_requests ADD CONSTRAINT travel_requests_status_check CHECK (status IN ('draft', 'open', 'on_hold', 'converted', 'closed', 'withdrawn', 'rejected', 'expired'))"
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        if (DB::table('travel_requests')->whereNotIn('status', ['open', 'closed'])->exists()) {
            throw new RuntimeException('Travel requests use statuses that the legacy check constraint does not permit.');
        }

        DB::statement('ALTER TABLE travel_requests DROP CONSTRAINT IF EXISTS travel_requests_status_check');
        DB::statement(
            "ALTER TABLE travel_requests ADD CONSTRAINT travel_requests_status_check CHECK (status IN ('open', 'closed'))"
        );
    }
};
