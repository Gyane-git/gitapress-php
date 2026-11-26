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
        Schema::table('audios', function (Blueprint $table) {
            if (!Schema::hasColumn('audios', 'audio_type')) {
                $table->string('audio_type', 50)->default('audio')->after('language_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audios', function (Blueprint $table) {
            if (Schema::hasColumn('audios', 'audio_type')) {
                $table->dropColumn('audio_type');
            }
        });
    }
};
