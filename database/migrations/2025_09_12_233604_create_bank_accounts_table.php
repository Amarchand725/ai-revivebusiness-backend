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
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->unsignedTinyInteger('dba_id')->references('id')->on('dbas'); 
            $table->string('bank_name')->nullable();
            $table->string('full_name')->nullable();
            $table->enum('account_owner', ['individual', 'business'])->nullable();
            $table->string('bussiness_name')->nullable();
            $table->enum('account_type', ['savings', 'current'])->nullable();
            $table->string('routing_number', 100)->nullable();
            $table->string('account_number', 100)->nullable();
            $table->boolean('fee_deduct_other')->default(false)->comment('Fee will be deducted from other account');
            $table->unsignedTinyInteger('present_transaction')->default(0);
            $table->unsignedTinyInteger('moto_transaction')->default(0);
            $table->unsignedTinyInteger('ecom_transaction')->default(0)->comment('sum present, moto , ecom transaction !> 100');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
