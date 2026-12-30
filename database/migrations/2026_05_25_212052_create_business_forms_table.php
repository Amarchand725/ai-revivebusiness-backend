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
        Schema::create('business_forms', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            
            // Client Information
            $table->string('client_name')->nullable();
            $table->string('client_email')->nullable();
            $table->string('client_email_password')->nullable();
            $table->string('client_phone')->nullable();
            $table->string('client_ssn')->nullable();
            $table->text('client_physical_address')->nullable();
            $table->string('client_drivers_license')->nullable();
            $table->string('llc_name')->nullable();
            $table->string('nature_of_job')->nullable();

            // Personal Information
            $table->string('full_name')->nullable();
            $table->string('personal_phone_number')->nullable();
            $table->string('personal_email')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('personal_ssn_number')->nullable();
            $table->text('residential_address')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_forms');
    }
};
