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
        Schema::table('states', function (Blueprint $table) {
            if (! Schema::hasColumn('states', 'iso2')) {
                $table->string('iso2', 5)->nullable()->after('name');
            }
            if (! Schema::hasColumn('states', 'type')) {
                $table->string('type', 5)->nullable()->after('iso2')->unique();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('states', function (Blueprint $table) {
            $table->dropColumn(['iso2', 'type']);
        });

        if (Schema::hasColumn('states', 'iso2')) {
            Schema::table('states', function (Blueprint $table) {
                $table->dropColumn([
                    'iso2',
                    'type',
                ]);
            });
        }
    }
};
