<?php

use App\Enum\InvoiceStatusEnum;
use App\Enum\PaymentStatusEnum;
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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('payment_type_id')->nullable()->constrained('payment_types')->nullOnDelete();
            $table->foreignId('gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete();
            $table->foreignId('payment_account_id')->nullable()->constrained('payment_accounts')->nullOnDelete();
            $table->string('transaction_id')->nullable();
            $table->timestamp('transaction_time')->nullable();
            $table->decimal('amount', 10, 2)->default(0)->comment('actual currency')->index();
            $table->decimal('usd_amount', 10, 2)->default(0)->comment('usd converted currency');
            $table->enum('type', ['credit', 'debit', 'cancel'])->default('credit');
            $table->ipAddress("client_ip")->nullable();
            $table->string('cc_type')->nullable();
            $table->string('note')->nullable();
            $table->string('status')->default(PaymentStatusEnum::UNPAID->value);
            $table->json('response')->nullable()->comment('service_response');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
