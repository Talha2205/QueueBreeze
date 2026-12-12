<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('specialty', 120)->nullable();
            $table->string('token_prefix', 3);
            $table->unsignedSmallInteger('avg_consultation_minutes')->default(10);
            $table->boolean('is_available_today')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['clinic_id', 'token_prefix']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
