<?php

use App\Models\MessageTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('channel', 20);
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['clinic_id', 'type', 'channel']);
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->unsignedInteger('attempts')->default(0)->after('status');
            $table->index(['clinic_id', 'status']);
        });

        Schema::table('clinics', function (Blueprint $table) {
            // Open WhatsApp links in the installed desktop app (whatsapp://) instead of wa.me in the browser.
            $table->boolean('whatsapp_desktop')->default(false)->after('notification_mode');
        });

        // Clinics that already exist get the default wording too.
        $now = now();
        foreach (DB::table('clinics')->pluck('id') as $clinicId) {
            DB::table('message_templates')->insert(array_map(
                fn (array $row) => $row + ['clinic_id' => $clinicId, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                MessageTemplate::defaultRows(),
            ));
        }
    }

    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->dropColumn('whatsapp_desktop');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex(['clinic_id', 'status']);
            $table->dropColumn('attempts');
        });

        Schema::dropIfExists('message_templates');
    }
};
