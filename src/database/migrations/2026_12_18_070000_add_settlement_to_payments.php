<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable()->change();
            $table->string('proof_name')->nullable()->change();
            $table->string('proof_mime', 127)->nullable()->change();
            $table->unsignedBigInteger('proof_size')->nullable()->change();
        });

        DB::statement("CREATE UNIQUE INDEX payments_one_settlement_per_booking ON payments (booking_id) WHERE type = 'settlement'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS payments_one_settlement_per_booking');

        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable(false)->change();
            $table->string('proof_name')->nullable(false)->change();
            $table->string('proof_mime', 127)->nullable(false)->change();
            $table->unsignedBigInteger('proof_size')->nullable(false)->change();
        });
    }
};
