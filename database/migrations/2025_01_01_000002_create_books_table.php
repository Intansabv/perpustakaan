<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('author');
            $table->string('category');
            $table->unsignedSmallInteger('year');
            $table->string('isbn')->unique();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('available')->default(0);
            $table->string('cover')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('category');
            $table->fullText(['title', 'author']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
