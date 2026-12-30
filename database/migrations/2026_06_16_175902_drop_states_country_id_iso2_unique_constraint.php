<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::table('states', function (Blueprint $table) {
            if ($this->indexExists('states', 'states_country_id_iso2_unique')) {
                $table->dropUnique('states_country_id_iso2_unique');
            }
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::table('states', function (Blueprint $table) {
            $table->unique(['country_id', 'iso2'], 'states_country_id_iso2_unique');
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        return collect(DB::select(
            "SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index]
        ))->isNotEmpty();
    }
};
