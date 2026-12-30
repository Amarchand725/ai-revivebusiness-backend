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
        Schema::create('payment_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('invoice_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('amount')->nullable();
            $table->timestamp('payment_status_date')->nullable();
            $table->text('payment_status_reason')->nullable();
            $table->string('payment_status_id')->nullable();
            $table->string('refund_amount')->nullable();
            $table->string('user_ip')->nullable();
            $table->string('payment_status')->nullable()->default('success');
            $table->datetime('transaction_time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_histories');
    }
};
