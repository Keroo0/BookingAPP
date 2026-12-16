<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable();
            $table->enum('role', ['customer', 'admin'])->default('customer');
        });
    }

    public function down(): void
    {
        // The extension can be shared by unrelated constraints in this database.
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role']);
        });
    }
};
