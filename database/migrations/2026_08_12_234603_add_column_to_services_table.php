<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (! Schema::hasColumn('services', 'service_category_id')) {
                // Column doesn't exist yet — create it with the FK constraint.
                $table->foreignId('service_category_id')
                    ->nullable()
                    ->after('status_id')
                    ->constrained()
                    ->nullOnDelete();
            } elseif (! $this->foreignKeyExists('services', 'service_category_id')) {
                // Column exists but the FK constraint doesn't — add just the constraint.
                $table->foreign('service_category_id')
                    ->references('id')->on('service_categories')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (Schema::hasColumn('services', 'service_category_id')) {
                $table->dropForeign(['service_category_id']);
                $table->dropColumn('service_category_id');
            }
        });
    }

    /**
     * Check whether a foreign key constraint already exists on a column (MySQL).
     */
    private function foreignKeyExists(string $table, string $column): bool
    {
        $dbName = DB::getDatabaseName();

        $result = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = ?
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ", [$dbName, $table, $column]);

        return count($result) > 0;
    }
};
