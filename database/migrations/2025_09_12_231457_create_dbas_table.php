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
        Schema::create('dbas', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('lead_id')->references('id')->on('leads')->nullable();
            $table->unsignedTinyInteger('state_id')->references('id')->on('states')->nullable();
            $table->unsignedTinyInteger('legal_info_id')->references('id')->on('dbas')->nullable()->comment('if record is same => null or parent id'); 
            $table->unsignedBigInteger('status_id')->nullable()->constrained('statuses')->cascadeOnUpdate()->nullOnDelete();
            $table->boolean('status')->default(1)->comment('1=>active,0=>de-active');
            $table->enum('type', ['sales', 'normal'])->default('normal');
            $table->string('name', 100)->nullable();
            $table->string('email')->nullable();            
            $table->string('phone')->nullable();
            $table->string('fax_phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('zip')->nullable(); 
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dbas');
    }
};
