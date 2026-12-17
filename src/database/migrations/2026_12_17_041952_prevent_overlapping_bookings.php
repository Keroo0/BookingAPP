<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Existing expired holds could overlap bookings made before this constraint.
        DB::statement(<<<'SQL'
            UPDATE bookings
            SET status = 'expired', updated_at = CURRENT_TIMESTAMP AT TIME ZONE 'UTC'
            WHERE status = 'pending_payment' AND expires_at <= (CURRENT_TIMESTAMP AT TIME ZONE 'UTC')
        SQL);

        // The date and times are local WIB values. Only the start is inclusive.
        DB::statement(<<<'SQL'
            ALTER TABLE bookings
                ADD CONSTRAINT bookings_valid_period CHECK (
                    end_time > start_time AND period = tsrange(date + start_time, date + end_time, '[)')
                ),
                ADD CONSTRAINT bookings_no_active_overlap EXCLUDE USING gist (
                    court_id WITH =, period WITH &&
                ) WHERE (status IN ('pending_payment', 'pending_verification', 'confirmed', 'reschedule_requested'))
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE bookings DROP CONSTRAINT bookings_no_active_overlap, DROP CONSTRAINT bookings_valid_period');
    }
};
