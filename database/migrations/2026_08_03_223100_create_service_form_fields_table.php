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
        Schema::create('service_form_fields', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->unsignedBigInteger('service_form_section_id')->nullable()->constrained('service_form_sections')->cascadeOnUpdate()->nullOnDelete();
            $table->string('key')->nullable();
            $table->string('label')->nullable();
            $table->string('type')->nullable();
            $table->string('placeholder')->nullable();
            $table->string('help_text')->nullable();
            $table->string('default_value')->nullable();
            $table->string('validation')->nullable();
            $table->boolean('required')->default(0);
            $table->integer('width')->nullable();
            $table->boolean('is_active')->default(1);
            $table->integer('sort_order')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_form_fields');
    }
};
