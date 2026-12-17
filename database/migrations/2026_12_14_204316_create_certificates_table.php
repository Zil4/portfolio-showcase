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
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->restrictOnDelete();
            $table->string('issuer', 120);
            $table->string('title', 180);
            $table->unsignedSmallInteger('year')->nullable();
            $table->text('verification_url')->nullable();
            $table->string('file_path')->nullable();
            $table->boolean('is_visible')->default(false);
            $table->timestamps();
            $table->index(['profile_id', 'is_visible', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
