<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = '{clinic}: Your token is {token} for {doctor}. You are {position} in line. Est. wait {wait}. Track live: {link}';

    private const NEW = "{clinic}: Your token is *{token}* for {doctor}. You are {position} in line. Est. wait {wait}.\n\nYour QR code and live position: {link}\nShow the QR code at reception when you arrive.";

    /** Only clinics still on the old default get the new WhatsApp wording; edited messages are left alone. */
    public function up(): void
    {
        $this->swap(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->swap(self::NEW, self::OLD);
    }

    private function swap(string $from, string $to): void
    {
        DB::table('message_templates')
            ->where('type', 'JOINED')
            ->where('channel', 'WHATSAPP')
            ->where('body', $from)
            ->update(['body' => $to, 'updated_at' => now()]);
    }
};
