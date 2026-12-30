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
        Schema::table('services', function (Blueprint $table) {
            $table->boolean('is_recurring')->default(false)->after('external_charges');
        });

        // Order line items: every service of an order lives here (recurring or not).
        // Subscriptions are created only for recurring services; billing cycle
        // lives on the subscription, is_recurring here is a snapshot at order time.
        Schema::create('order_services', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained();
            $table->double('price')->default(0);
            $table->boolean('is_recurring')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_services');

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('is_recurring');
        });
    }
};
