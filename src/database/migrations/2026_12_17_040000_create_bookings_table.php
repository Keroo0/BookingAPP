<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code')->nullable()->unique();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('duration');
            $table->integer('hourly_rate');
            $table->integer('total_amount');
            $table->integer('dp_amount');
            $table->string('status', 32)->default('pending_payment');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['court_id', 'date', 'status']);
        });

        DB::statement('ALTER TABLE bookings ADD COLUMN period tsrange NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
