<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('court_blocks', function (Blueprint $table) {
            $table->foreignId('court_id')->constrained();
            $table->date('date');
            $table->time('start_time');
            $table->primary(['court_id', 'date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('court_blocks');
    }
};
