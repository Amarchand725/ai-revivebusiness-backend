<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Countries: name and iso_code should each be unique
        Schema::table('countries', function (Blueprint $table) {
            $table->string('name', 100)->unique()->change();
            $table->char('iso_code', 2)->nullable()->unique()->change();
        });

        // States: drop wrong globally-unique constraints, add correct composites
        Schema::table('states', function (Blueprint $table) {
            if ($this->indexExists('states', 'states_iso2_unique')) {
                $table->dropUnique('states_iso2_unique');
            }
            if ($this->indexExists('states', 'states_type_unique')) {
                $table->dropUnique('states_type_unique');
            }

            // name is unique per country (iso2 excluded — nullable in many records)
            $table->unique(['country_id', 'name'], 'states_country_id_name_unique');
        });

        // Cities: name must be unique within a state
        Schema::table('cities', function (Blueprint $table) {
            $table->unique(['state_id', 'name'], 'cities_state_id_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropUnique(['iso_code']);
        });

        Schema::table('states', function (Blueprint $table) {
            $table->dropUnique('states_country_id_name_unique');
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->dropUnique('cities_state_id_name_unique');
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        return collect(DB::select(
            "SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index]
        ))->isNotEmpty();
    }
};
