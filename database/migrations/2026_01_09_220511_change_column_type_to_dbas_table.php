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
        Schema::table('dbas', function (Blueprint $table) {
            $table->unsignedBigInteger('lead_id')->nullable()->change(); // was unsignedBigInteger
            $table->unsignedBigInteger('state_id')->nullable()->change(); // was unsignedBigInteger
            $table->unsignedBigInteger('legal_info_id')->nullable()->change(); // was unsignedBigInteger
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dbas', function (Blueprint $table) {
            $table->unsignedBigInteger('lead_id')->nullable()->change(); // was unsignedBigInteger
            $table->unsignedBigInteger('state_id')->nullable()->change(); // was unsignedBigInteger
            $table->unsignedBigInteger('legal_info_id')->nullable()->change(); // was unsignedBigInteger
        });
    }
};
