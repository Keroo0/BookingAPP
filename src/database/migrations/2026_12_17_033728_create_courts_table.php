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
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->time('opens_at')->comment('WIB');
            $table->time('closes_at')->comment('WIB');
            $table->integer('weekday_rate')->comment('Rupiah per jam, Senin-Jumat');
            $table->integer('weekend_rate')->comment('Rupiah per jam, Sabtu-Minggu');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courts');
    }
};
