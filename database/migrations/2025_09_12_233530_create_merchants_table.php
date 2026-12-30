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
        Schema::create('merchants', function (Blueprint $table) {  
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->unsignedTinyInteger('dba_id')->references('id')->on('dbas'); 
            $table->string( 'federal_tax_id')->unique()->nullable();
            $table->unsignedTinyInteger('no_locations')->nullable();
            $table->integer('business_years')->nullable();
            $table->integer('business_months')->nullable();
            $table->enum('ownership_type', ['llc_private', 'partnership', 'corporation', 'sole_proprietorship', 'llc_public'])->nullable();
            $table->enum('business_category', ['retail', 'wholesale', 'service', 'restaurant', 'other'])->nullable();
            $table->double('avg_month_sales')->nullable();
            $table->enum('business_type', ['b2b', 'b2c', 'both'])->nullable();
            $table->string('business_name')->nullable();
            $table->string('return_policy')->nullable();
            $table->enum('delivery_days', ['0-3', '4-7', '8-14', '15-30', '30+'])->nullable();
            $table->string('website')->unique()->nullable();
            $table->enum('fees_category', ['Tier', 'Pass Through', 'Flat Rate', 'Other'])->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
