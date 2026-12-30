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
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('equipment_type_id')->constrained()->cascadeOnDelete()->nullable();
            $table->foreignId('manufacturer_id')->constrained()->cascadeOnDelete()->nullable();
            $table->foreignId('equipment_model_id')->constrained()->cascadeOnDelete()->nullable();
            $table->foreignId('dba_id')->constrained()->cascadeOnDelete();
            $table->boolean('add_terminal')->default(false);
            $table->boolean('add_gateway')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
