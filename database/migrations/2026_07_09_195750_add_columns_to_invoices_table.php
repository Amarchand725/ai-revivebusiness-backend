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
        Schema::table('invoices', function (Blueprint $table) {
            $table->nullableMorphs('model');

            $table->foreignId('company_id')
                ->nullable()
                ->after('account_id')
                ->constrained()
                ->nullOnDelete();

            $table->double('usd_amount')->nullable()->after('amount');

            $table->timestamp('expires_at')->nullable()->after('sale_type');

            $table->unsignedTinyInteger('payment_attempts')
                ->default(0)
                ->after('should_send_contract');

            $table->timestamp('last_payment_attempt_at')
                ->nullable()
                ->after('payment_attempts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropMorphs('model');

            $table->dropConstrainedForeignId('company_id');

            $table->dropColumn([
                'usd_amount',
                'expires_at',
                'payment_attempts',
                'last_payment_attempt_at',
            ]);
        });
    }
};