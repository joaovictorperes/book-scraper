<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** "completed_with_errors" tem 21 caracteres; a coluna aceitava 20. */
    public function up(): void
    {
        Schema::table('scrape_runs', function (Blueprint $table) {
            $table->string('status', 30)->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('scrape_runs', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });
    }
};
