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
        Schema::table('countries', function (Blueprint $table) {
            if (! Schema::hasColumn('countries', 'iso2')) {
                $table->string('iso2', 3)->nullable()->after('iso_code')->unique();
            }
            if (! Schema::hasColumn('countries', 'iso3')) {
                $table->string('iso3', 3)->nullable()->after('iso2')->unique();
            }

            if (! Schema::hasColumn('countries', 'phone_code')) {
                $table->string('phone_code')->nullable()->after('iso3');
            }

            if (! Schema::hasColumn('countries', 'currency')) {
                $table->string('currency')->nullable()->after('phone_code');
            }

            if (! Schema::hasColumn('countries', 'currency_name')) {
                $table->string('currency_name')->nullable()->after('currency');
            }

            if (! Schema::hasColumn('countries', 'currency_symbol')) {
                $table->string('currency_symbol')->nullable()->after('currency_name');
            }

            if (! Schema::hasColumn('countries', 'type')) {
                $table->string('type')->nullable()->after('currency_symbol');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('countries', 'iso2')) {
            Schema::table('countries', function (Blueprint $table) {
                $table->dropColumn([
                    'iso2',
                    'iso3',
                    'phone_code',
                    'currency',
                    'currency_name',
                    'currency_symbol',
                    'type',
                ]);
            });
        }
    }
};
