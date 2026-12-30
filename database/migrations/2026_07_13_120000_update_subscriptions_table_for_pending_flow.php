<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Guarded so the migration can run against a database that is already
        // partly (or fully) in this state without blowing up on the index steps.
        Schema::table('subscriptions', function (Blueprint $table) {
            // order_id FK relies on the composite unique index (order_id is its leftmost
            // column), so give it a dedicated index before dropping the unique.
            if (! Schema::hasIndex('subscriptions', 'subscriptions_order_id_index')) {
                $table->index('order_id');
            }
        });

        if (Schema::hasIndex('subscriptions', 'sub_ord_id_ser_id_payacc_id_status_unique')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->dropUnique('sub_ord_id_ser_id_payacc_id_status_unique');
            });
        }

        // Card and payment account are unknown at order time; they get attached
        // when the customer pays the invoice.
        DB::statement('ALTER TABLE subscriptions MODIFY payment_account_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE subscriptions MODIFY card_id BIGINT UNSIGNED NULL');
        DB::statement("ALTER TABLE subscriptions MODIFY status ENUM('pending','active','cancelled','paused','expired') NOT NULL DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE subscriptions MODIFY status ENUM('active','cancelled','paused','expired') NOT NULL DEFAULT 'active'");
        DB::statement('ALTER TABLE subscriptions MODIFY payment_account_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE subscriptions MODIFY card_id BIGINT UNSIGNED NOT NULL');

        if (! Schema::hasIndex('subscriptions', 'sub_ord_id_ser_id_payacc_id_status_unique')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->unique(['order_id', 'service_id', 'payment_account_id', 'status'], 'sub_ord_id_ser_id_payacc_id_status_unique');
            });
        }

        if (Schema::hasIndex('subscriptions', 'subscriptions_order_id_index')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->dropIndex('subscriptions_order_id_index');
            });
        }
    }
};
