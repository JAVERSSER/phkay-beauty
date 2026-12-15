<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            // Which built-in illustration to draw (see product-art.tsx).
            $table->string('artwork', 20);
            $table->string('color', 7);
            // Lowest variant price in cents. Copied here so that sorting by
            // price can use an index instead of joining every variant.
            $table->unsignedInteger('price_from')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'created_at']);
            $table->index(['is_active', 'price_from']);
            $table->index(['category_id', 'is_active', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
