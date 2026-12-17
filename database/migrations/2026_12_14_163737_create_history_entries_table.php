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
        Schema::create('history_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->restrictOnDelete();
            $table->string('kind', 16);
            $table->string('organization');
            $table->string('title');
            $table->string('period', 80);
            $table->text('description');
            $table->decimal('gpa', 3, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(10);
            $table->boolean('is_visible')->default(false);
            $table->timestamps();
            $table->index(['profile_id', 'is_visible', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('history_entries');
    }
};
