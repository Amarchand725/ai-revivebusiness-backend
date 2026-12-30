<?php

use App\Enum\BillingCycleEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 2026_07_09_174753_create_subscriptions_table was edited in place after it had
 * already run on some databases, so those still carry the original column names
 * (account_id, billing_cycle_id, gateway_subscription_id) and the original
 * unique index. This migration renames them forward to the shape the create
 * migration produces today, so the pending-flow migration that follows has the
 * columns it expects.
 *
 * Every step is guarded: on a database already created from the current version
 * of the create migration this is a no-op.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('subscriptions')) {
            return;
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('subscriptions', 'account_id') && ! Schema::hasColumn('subscriptions', 'payment_account_id')) {
                $table->renameColumn('account_id', 'payment_account_id');
            }

            if (Schema::hasColumn('subscriptions', 'gateway_subscription_id') && ! Schema::hasColumn('subscriptions', 'gateway_id')) {
                $table->renameColumn('gateway_subscription_id', 'gateway_id');
            }
        });

        // billing_cycle_id was a foreign key to the billing_cycles table, which has
        // since been dropped in favour of an enum. There is no id -> value mapping
        // left to read, so carry values over only when that table is still around.
        if (! Schema::hasColumn('subscriptions', 'billing_cycle')) {
            $values = array_column(BillingCycleEnum::cases(), 'value');

            Schema::table('subscriptions', function (Blueprint $table) use ($values) {
                $table->enum('billing_cycle', $values)
                    ->default(BillingCycleEnum::YEARLY->value)
                    ->after('card_id');
            });

            if (Schema::hasColumn('subscriptions', 'billing_cycle_id') && Schema::hasTable('billing_cycles')) {
                DB::table('subscriptions')
                    ->join('billing_cycles', 'billing_cycles.id', '=', 'subscriptions.billing_cycle_id')
                    ->whereIn(DB::raw('LOWER(billing_cycles.name)'), $values)
                    ->update(['subscriptions.billing_cycle' => DB::raw('LOWER(billing_cycles.name)')]);
            }
        }

        if (Schema::hasColumn('subscriptions', 'billing_cycle_id')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->dropColumn('billing_cycle_id');
            });
        }

        // The legacy unique blocks multiple pending subscriptions per order in the
        // same way the renamed one does, so it goes too. order_id is its leftmost
        // column, so give order_id its own index first in case a foreign key is
        // leaning on it. The pending-flow migration that runs next then skips this.
        if (Schema::hasIndex('subscriptions', 'subscriptions_order_id_service_id_status_unique')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                if (! Schema::hasIndex('subscriptions', 'subscriptions_order_id_index')) {
                    $table->index('order_id');
                }
            });

            Schema::table('subscriptions', function (Blueprint $table) {
                $table->dropUnique('subscriptions_order_id_service_id_status_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Deliberately not reversed: this only realigns databases that drifted from
        // the create migration, and renaming back would re-break the columns the
        // application reads today.
    }
};
