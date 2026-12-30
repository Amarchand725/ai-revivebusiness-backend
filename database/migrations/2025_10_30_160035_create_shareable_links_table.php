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
        Schema::create('shareable_links', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            // Foreign keys
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->string('password');                 // Hashed 5-digit PIN/password
            $table->timestamp('expires_at')->nullable();

            // Tracking
            $table->timestamp('last_at')->nullable();   // When client accessed successfully
            $table->boolean('status')->default(1)->comment('1=active, 0=expired');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shareable_links');
    }
};
