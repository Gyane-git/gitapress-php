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
        if (!Schema::hasTable('carousel_images')) {
            return;
        }

        Schema::table('carousel_images', function (Blueprint $table) {
            if (!Schema::hasColumn('carousel_images', 'caption')) {
                $table->string('caption')->nullable()->after('product_code');
            }
            if (!Schema::hasColumn('carousel_images', 'carousel_for')) {
                $table->string('carousel_for', 50)->default('website')->after('file_path');
            }
            if (!Schema::hasColumn('carousel_images', 'display_order')) {
                $table->integer('display_order')->default(0)->after('carousel_for');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('carousel_images')) {
            return;
        }

        Schema::table('carousel_images', function (Blueprint $table) {
            if (Schema::hasColumn('carousel_images', 'caption')) {
                $table->dropColumn('caption');
            }
            if (Schema::hasColumn('carousel_images', 'carousel_for')) {
                $table->dropColumn('carousel_for');
            }
            if (Schema::hasColumn('carousel_images', 'display_order')) {
                $table->dropColumn('display_order');
            }
        });
    }
};
