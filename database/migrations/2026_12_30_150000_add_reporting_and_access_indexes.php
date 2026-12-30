<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_entity_statuses', function (Blueprint $table) {
            // Supports latest-status partitioning by model and descending log id.
            $table->index(['model_type', 'model_id', 'id'], 'les_model_latest_index');
        });

        Schema::table('entity_relationships', function (Blueprint $table) {
            // Supports user-scoped dashboard/list access and order visibility.
            $table->index(['model_type', 'user_id', 'model_id'], 'er_model_user_index');
        });

        Schema::table('leads', function (Blueprint $table) {
            // Supports author-scoped dashboard and listing date ranges.
            $table->index(['author_id', 'deleted_at', 'created_at'], 'leads_author_live_created_index');
        });

        Schema::table('payments', function (Blueprint $table) {
            // Supports revenue/refund reporting by transaction period.
            $table->index(['deleted_at', 'transaction_time'], 'payments_live_transaction_index');
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropIndex('payments_live_transaction_index'));
        Schema::table('leads', fn (Blueprint $table) => $table->dropIndex('leads_author_live_created_index'));
        Schema::table('entity_relationships', fn (Blueprint $table) => $table->dropIndex('er_model_user_index'));
        Schema::table('log_entity_statuses', fn (Blueprint $table) => $table->dropIndex('les_model_latest_index'));
    }
};
