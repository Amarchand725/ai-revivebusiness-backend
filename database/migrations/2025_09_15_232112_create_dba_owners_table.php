<?php

use App\Enum\BankruptTypeEnum;
use App\Enum\DesignationEnum;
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
        Schema::create('dba_owners', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->unsignedTinyInteger('dba_id')->references('id')->on('dbas');
            $table->string('full_name')->nullable();
            $table->string('email', 100)->nullable();
            $table->string('number', 100)->nullable();
            $table->string("ssn", 100)->nullable();
            $table->unsignedTinyInteger('ownership_percentage')->nullable();
            $table->enum('designation', DesignationEnum::values())->nullable();
            $table->date('doj')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip')->nullable();
            $table->string('license_no', 100)->nullable();
            $table->date('license_expiry_date')->nullable();
            $table->string('license_state', 100)->nullable();
            $table->boolean('is_manager')->default(false);
            $table->boolean('is_authorized')->default(false);
            $table->enum('bankrupt', BankruptTypeEnum::values())->nullable();
            $table->date('bankrupt_date')->nullable();
            $table->boolean('owners_terminated_bankcards')->default(false)->comment('Have Merchant / Owners / Principals ever been terminated from accepting bankcards for this business or any other business?');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dba_owners');
    }
};
