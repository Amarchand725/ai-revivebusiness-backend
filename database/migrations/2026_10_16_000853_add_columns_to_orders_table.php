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
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('service_plan_id')
                    ->nullable()
                    ->after('payment_type_id')
                    ->constrained()
                    ->nullOnDelete();
            $table->decimal('state_fee')->default(0)->after('sale_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['service_plan_id', 'state_fee']);
        });
    }
};
