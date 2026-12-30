<?php

use App\Enum\InvoiceStatusEnum;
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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('author_id')->nullable();
            $table->foreignId('lead_id')->nullable();
            $table->foreignId('currency_id')->nullable();
            $table->foreignId('account_id')->nullable();
            $table->foreignId('payment_type_id')->nullable();
            $table->foreignId('user_id')->nullable()->comment('This is lead agent user id');
            $table->string("custom_invoice_id")->nullable();
            $table->string("address")->nullable();
            $table->string("zip_code")->nullable();
            $table->string("state")->nullable();
            $table->string("token")->nullable();
            $table->string("invoice_url")->nullable();
            $table->double("amount")->nullable();
            $table->string("direct_charge_url")->nullable();
            $table->text("description")->nullable();
            $table->text("reason_for_no_milestone")->nullable();
            $table->string("type_of_payment")->nullable();
            $table->string("sale_type")->nullable();
            $table->tinyInteger("should_send_contract")->default(1);
            $table->enum('status',  array_column(InvoiceStatusEnum::cases(), 'value'))->default(value: InvoiceStatusEnum::UNPAID->value);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
