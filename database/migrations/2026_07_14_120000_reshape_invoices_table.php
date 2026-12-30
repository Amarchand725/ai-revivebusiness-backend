<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Slim the invoices table down to the order-centric shape: drop all the
     * lead-invoice / payment-page bloat and link invoices directly to an order.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Order-centric additions.
            if (! Schema::hasColumn('invoices', 'order_id')) {
                $table->foreignId('order_id')->nullable()->after('author_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('invoices', 'brand_id')) {
                $table->foreignId('brand_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('invoices', 'note')) {
                $table->string('note')->nullable()->after('payment_type_id');
            }
        });

        // Drop the morph link (index + columns) that pointed invoices at any model.
        if (Schema::hasColumn('invoices', 'model_type')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropMorphs('model');
            });
        }

        $drop = array_values(array_filter([
            'lead_id', 'service_id', 'user_id', 'custom_invoice_id',
            'address', 'zip_code', 'state', 'city', 'token', 'invoice_url',
            'total_amount', 'paid_amount', 'due_amount', 'direct_charge_url',
            'description', 'reason_for_no_milestone', 'type_of_payment',
            'sale_type', 'priority', 'should_send_contract',
        ], fn ($col) => Schema::hasColumn('invoices', $col)));

        if ($drop) {
            Schema::table('invoices', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }

    /**
     * Reverse the migrations (best-effort; dropped columns come back nullable).
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'order_id')) {
                $table->dropConstrainedForeignId('order_id');
            }
            if (Schema::hasColumn('invoices', 'brand_id')) {
                $table->dropConstrainedForeignId('brand_id');
            }
            if (Schema::hasColumn('invoices', 'note')) {
                $table->dropColumn('note');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->nullableMorphs('model');
            $table->foreignId('lead_id')->nullable();
            $table->foreignId('service_id')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->string('custom_invoice_id')->nullable();
            $table->string('address')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('state')->nullable();
            $table->string('token')->nullable();
            $table->string('invoice_url')->nullable();
            $table->double('total_amount')->nullable();
            $table->double('paid_amount')->nullable();
            $table->double('due_amount')->nullable();
            $table->string('direct_charge_url')->nullable();
            $table->text('description')->nullable();
            $table->string('reason_for_no_milestone')->nullable();
            $table->string('type_of_payment')->nullable();
            $table->string('sale_type')->nullable();
            $table->string('priority')->nullable();
            $table->boolean('should_send_contract')->default(false);
        });
    }
};
