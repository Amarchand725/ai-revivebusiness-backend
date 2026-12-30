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
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId("payment_type_id")->reference("payment_types")->on('id');
            $table->foreignId("payment_gateway_id")->reference("payment_gateways")->on('id');
            $table->string("account_name")->nullable();
            $table->text("data")->nullable();
            $table->string('descriptions')->nullable();
            $table->float('daily_limit')->default(0);
            $table->float('monthly_limit')->default(0);
            $table->string("status",50)->nullable();
            $table->tinyInteger("max_allowed")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_accounts');
    }
};
