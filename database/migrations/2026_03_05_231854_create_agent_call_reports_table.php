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
        Schema::create('agent_call_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->unsignedBigInteger('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->unsignedBigInteger('dialed_from_assigned_number_id')->nullable()->constrained('agent_assigned_numbers')->cascadeOnUpdate()->nullOnDelete();
            $table->integer('no_of_dials')->default(0); // Total dials
            $table->integer('answered_calls')->default(0); // Calls answered
            $table->integer('interested_leads')->default(0); // Leads interested (>1 min)
            $table->time('call_duration')->nullable(); // Total duration in HH:MM:SS
            $table->date('report_date'); // Date of the entry
            $table->string('deleted_at')->nullable(); // Date of the entry
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_call_reports');
    }
};
