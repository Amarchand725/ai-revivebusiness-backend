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
        Schema::table('meetings', function (Blueprint $table) {
            $table->text('google_event_url')->nullable()->after('end_date_time');
            $table->enum('google_sync_status', ['pending', 'success', 'failed'])
                    ->default('pending')->after('google_event_url');
            $table->text('google_error_message')->nullable()->after('google_sync_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn(['google_event_url', 'google_sync_status', 'google_error_message']);
        });
    }
};
