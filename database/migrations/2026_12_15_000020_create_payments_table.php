<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One row for each order paid online. Cash orders have no payment. */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('tran_id', 20)->unique(); // our id for this payment at ABA PayWay
            $table->text('qr')->nullable(); // empty until PayWay has given us a QR code
            $table->text('deeplink')->nullable(); // opens the payment in ABA Mobile
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
