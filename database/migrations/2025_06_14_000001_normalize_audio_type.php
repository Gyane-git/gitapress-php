<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('audios') || !Schema::hasColumn('audios', 'audio_type')) {
            return;
        }

        DB::table('audios')->whereNull('audio_type')->update(['audio_type' => 'audio']);

        Schema::table('audios', function (Blueprint $table) {
            $table->string('audio_type', 255)->default('audio')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('audios') || !Schema::hasColumn('audios', 'audio_type')) {
            return;
        }

        Schema::table('audios', function (Blueprint $table) {
            $table->string('audio_type', 255)->nullable()->default(null)->change();
        });
    }
};
