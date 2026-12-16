<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // In cents and already part of the total. Older orders had no fee.
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->boolean('contact_telegram')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_fee', 'contact_telegram']);
        });
    }
};
