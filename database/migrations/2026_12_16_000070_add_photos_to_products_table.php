<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Paths on the public disk. Without a photo the drawing is shown.
            $table->string('photo')->nullable();
            // Shown on hover, or after a swipe on phones.
            $table->string('hover_photo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['photo', 'hover_photo']);
        });
    }
};
