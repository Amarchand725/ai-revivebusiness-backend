<?php

use App\Enum\OrderStatusEnum;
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('author_id')->nullable();
            $table->foreignId('lead_id')->nullable();
            $table->foreignId('company_id')->nullable();
            $table->foreignId('brand_id')->nullable();
            $table->foreignId('customer_id')->nullable();
            $table->foreignId('currency_id')->nullable();
            $table->foreignId('account_id')->nullable();
            $table->foreignId('payment_type_id')->nullable();
            $table->enum('status',  array_column(OrderStatusEnum::cases(), 'value'))->default(value: OrderStatusEnum::UNPAID->value);
            $table->string("sale_type")->nullable()->comment('upsell or front sale');
            $table->double("amount")->nullable();
            $table->string("zip")->nullable();
            $table->string("state")->nullable();
            $table->string("address")->nullable();
            $table->text("note")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
