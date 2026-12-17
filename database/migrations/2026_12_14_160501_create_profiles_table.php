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
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('display_name');
            $table->string('headline');
            $table->string('subtitle');
            $table->text('bio_data');
            $table->text('bio_web');
            $table->text('bio_design');
            $table->string('about_title');
            $table->text('about');
            $table->string('location');
            $table->string('location_short');
            $table->string('email');
            $table->string('whatsapp');
            $table->string('availability');
            $table->string('photo_path')->nullable();
            $table->string('cv_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
