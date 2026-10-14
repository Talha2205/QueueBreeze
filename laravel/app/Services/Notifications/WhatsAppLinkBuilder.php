<?php

namespace App\Services\Notifications;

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
            : 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
