<?php

namespace App\Services\Notifications;

use App\Models\Clinic;
use App\Support\Phone;

/** Click-to-send links: WhatsApp opens with the message typed in, and staff press Send from the clinic's own account. */
final class WhatsAppLinkBuilder
{
    /** @param string $phone E.164, e.g. +923001234567 */
    public function build(string $phone, string $message, bool $desktop = false): string
    {
        $digits = Phone::digits($phone);

        return $desktop
            ? 'whatsapp://send?phone='.$digits.'&text='.rawurlencode($message)
            : 'https://web.whatsapp.com/send?phone='.$digits.'&text='.rawurlencode($message);
    }

    /** Uses the clinic's choice between WhatsApp Web (web.whatsapp.com, straight to the chat with no landing page) and the desktop app. */
    public function forClinic(Clinic $clinic, string $phone, string $message): string
    {
        return $this->build($phone, $message, $clinic->whatsapp_desktop);
    }
}
