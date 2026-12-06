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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('authors')->restrictOnDelete('cascade');
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete('cascade');

            $table->string('title', 255);
            $table->text('description')->nullable();
            

            $table->decimal('price', 8, 2);
            $table->integer('stock_quantity')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
