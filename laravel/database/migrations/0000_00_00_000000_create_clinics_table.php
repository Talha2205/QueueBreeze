<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('notify_threshold')->default(3);
            $table->string('priority_rule', 20)->default('NEXT_IN_LINE');
            $table->unsignedSmallInteger('priority_after_n')->default(3);
            $table->string('recall_placement', 20)->default('FRONT');
            $table->boolean('prefer_checked_in')->default(true);
            $table->unsignedSmallInteger('wait_range_buffer_percent')->default(25);
            $table->string('notification_mode', 10)->default('log');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
