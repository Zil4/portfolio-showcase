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
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('site_title', 100)->nullable();
            $table->string('meta_description')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('share_image_path')->nullable();
            $table->json('social_links')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['site_title', 'meta_description', 'favicon_path', 'share_image_path', 'social_links']);
        });
    }
};
