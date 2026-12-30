<?php

use App\Enum\BillingCycleEnum;
use App\Enum\SubscriptionStatusEnum;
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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('order_id')->constrained();
            $table->foreignId('service_id')->constrained();
            $table->foreignId('payment_account_id')->constrained();
            $table->foreignId('card_id')->constrained();
             $table->enum('billing_cycle', array_column(BillingCycleEnum::cases(), 'value'))->default('yearly');
            $table->string('gateway_id')->nullable()->comment('Gateway subscription id');
            $table->double("price")->nullable();
            $table->date("start_date")->nullable();
            $table->date("next_billing_date")->nullable();
            $table->date("end_date")->nullable();
            $table->json("extra")->nullable();
            $table->json("gateway_response")->nullable();
            $table->enum('status',  array_column(SubscriptionStatusEnum::cases(), 'value'))->default(value: SubscriptionStatusEnum::ACTIVE->value);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['order_id','service_id','payment_account_id', 'status'],"sub_ord_id_ser_id_payacc_id_status_unique");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
