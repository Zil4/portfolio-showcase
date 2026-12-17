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
        Schema::create('daily_traffic', function (Blueprint $table) {
            $table->date('day');
            $table->string('page', 64);
            $table->unsignedBigInteger('views');
            $table->unsignedBigInteger('visits');
            $table->primary(['day', 'page']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_traffic');
    }
};
