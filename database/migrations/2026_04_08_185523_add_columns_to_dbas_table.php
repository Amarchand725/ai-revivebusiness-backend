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
            $table->date('submission_date')->nullable()->after('ssn');
            $table->string('monthly_volume')->nullable()->after('submission_date');
            $table->string('monthly_lease')->nullable()->after('monthly_volume');
            $table->boolean('is_bundled')->nullable()->default(0)->after('monthly_lease');
            $table->string('processing_offered')->nullable()->after('is_bundled');
            $table->string('highest_ticket')->nullable()->after('processing_offered');
            $table->string('fns_number_for_ebt')->nullable()->after('highest_ticket');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dbas', function (Blueprint $table) {
            $table->dropColumn([
                'submission_date', 'monthly_volume', 'monthly_lease', 
                'is_bundled', 'processing_offered', 'highest_ticket',
                'fns_number_for_ebt'
            ]);
        });
    }
};
