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
        Schema::table('equipment_logs', function (Blueprint $table) {
            $table
                ->string('activation_status_id')
                ->nullable()
                ->after('status_id')
                ->comment('Activated, Not Activated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipment_logs', function (Blueprint $table) {
            $table->dropColumn(['activation_status_id']);
        });
    }
};
