<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reduce brand_payment_accounts to a pure pivot: keep only brand_id and
 * payment_account_id, drop everything else (id, uuid, author_id, priority,
 * status, timestamps, soft delete).
 */
return new class extends Migration
{
    public function up(): void
    {
        // `id` is an auto-increment primary key — remove auto_increment and the
        // primary key before the column can be dropped.
        DB::statement('ALTER TABLE brand_payment_accounts MODIFY id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE brand_payment_accounts DROP PRIMARY KEY');

        Schema::table('brand_payment_accounts', function (Blueprint $table) {
            $table->dropUnique('brand_payment_accounts_uuid_unique');
            $table->dropColumn([
                'id', 'uuid', 'author_id', 'priority', 'status',
                'created_at', 'updated_at', 'deleted_at',
            ]);
        });

        // Composite primary key keeps it a clean pivot and prevents duplicate links.
        Schema::table('brand_payment_accounts', function (Blueprint $table) {
            $table->primary(['brand_id', 'payment_account_id']);
        });
    }

    public function down(): void
    {
        Schema::table('brand_payment_accounts', function (Blueprint $table) {
            $table->dropPrimary(['brand_id', 'payment_account_id']);
        });

        Schema::table('brand_payment_accounts', function (Blueprint $table) {
            $table->id()->first();
            $table->uuid()->unique()->after('id');
            $table->foreignId('author_id')->after('uuid');
            $table->integer('priority')->unsigned()->default(0);
            $table->string('status')->default('0');
            $table->timestamps();
            $table->softDeletes();
        });
    }
};
