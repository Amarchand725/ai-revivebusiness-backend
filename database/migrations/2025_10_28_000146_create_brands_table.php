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
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique()->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('brand_category_id')->nullable()->constrained('brand_categories')->nullOnDelete();
            $table->string('type', 100)->nullable(); //like ppc, seo
            $table->string('name', 100)->nullable();
            $table->string('logo', 100)->nullable();
            $table->string('url', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->double('invoice_limit')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
