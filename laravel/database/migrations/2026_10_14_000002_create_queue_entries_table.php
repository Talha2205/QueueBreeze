<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('token_number', 8);
            $table->unsignedInteger('sequence');
            $table->date('queue_date');
            $table->string('patient_name', 120);
            $table->string('patient_phone', 20)->nullable();
            $table->string('notification_channel', 20)->nullable();
            $table->text('fcm_token')->nullable();
            $table->string('source', 20);
            $table->boolean('is_priority')->default(false);
            $table->string('priority_reason')->nullable();
            $table->foreignId('priority_marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('WAITING');
            $table->boolean('checked_in')->default(false);
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('joined_at');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('skipped_at')->nullable();
            $table->boolean('approaching_notified')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['doctor_id', 'queue_date', 'sequence']);
            $table->index(['doctor_id', 'queue_date', 'status']);
        });

        Schema::create('queue_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_entry_id')->constrained()->cascadeOnDelete();
            $table->string('action', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_events');
        Schema::dropIfExists('queue_entries');
    }
};
