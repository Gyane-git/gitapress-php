<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create legacy tables that are present in the SQL dump but did not have
     * migrations. Existing installations keep their current tables and data.
     */
    public function up(): void
    {
        if (!Schema::hasTable('books')) {
            Schema::create('books', function (Blueprint $table) {
                $table->id();
                $table->string('book_code', 20)->nullable();
                $table->string('book_name');
                $table->string('book_cover')->nullable();
                $table->string('book_file')->nullable();
                $table->integer('category_id')->nullable();
                $table->integer('guru_id')->nullable();
                $table->integer('language_id')->nullable();
                $table->integer('status')->default(0);
                $table->timestamps();
                $table->index(['status', 'created_at']);
                $table->index('category_id');
            });
        }

        if (!Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('category_name');
                $table->string('category_type', 50)->default('book');
                $table->tinyInteger('status')->default(0);
                $table->timestamps();
                $table->index(['category_type', 'status']);
            });
        }

        if (!Schema::hasTable('carousel_images')) {
            Schema::create('carousel_images', function (Blueprint $table) {
                $table->id();
                $table->string('product_code')->nullable();
                $table->string('caption')->nullable();
                $table->string('file_path', 500)->nullable();
                $table->string('carousel_for', 50)->default('website');
                $table->integer('display_order')->default(0);
                $table->tinyInteger('status')->default(0);
                $table->timestamps();
                $table->index(['carousel_for', 'status', 'display_order'], 'carousel_images_api_listing_index');
            });
        }

        if (!Schema::hasTable('inquiries')) {
            Schema::create('inquiries', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('subject');
                $table->string('message', 1000);
                $table->timestamps();
            });
        }
    }

    /**
     * This migration also adopts pre-existing legacy tables. Dropping them on
     * rollback could delete production content, so it intentionally does not
     * remove tables.
     */
    public function down(): void
    {
        // Intentionally left empty to protect legacy and production data.
    }
};
