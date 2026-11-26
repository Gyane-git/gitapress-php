<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            if (!Schema::hasColumn('password_reset_tokens', 'id')) {
                // Drop primary key on email if it exists
                try {
                    DB::statement('ALTER TABLE password_reset_tokens DROP PRIMARY KEY');
                } catch (\Throwable $e) {}

                DB::statement('ALTER TABLE password_reset_tokens MODIFY email VARCHAR(255) NULL');
                $table->id()->first();
            }
            if (!Schema::hasColumn('password_reset_tokens', 'phone')) {
                $table->string('phone', 50)->nullable()->index()->after('email');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            if (Schema::hasColumn('password_reset_tokens', 'phone')) {
                $table->dropColumn('phone');
            }
        });
    }
};
