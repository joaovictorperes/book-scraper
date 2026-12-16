<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->char('upc', 16)->unique();
            $table->string('source_url')->unique();
            $table->string('title');
            $table->decimal('price', 10, 2)->index();
            $table->char('currency', 3)->default('GBP');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedTinyInteger('rating')->index();
            $table->foreignId('category_id')->constrained();
            $table->timestamp('last_scraped_at')->nullable();
            $table->timestamps();
        });
        DB::statement(
            'ALTER TABLE books 
                ADD CONSTRAINT books_rating_check CHECK (rating BETWEEN 1 AND 5),
                ADD CONSTRAINT books_price_check CHECK (price >= 0)
            '
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
