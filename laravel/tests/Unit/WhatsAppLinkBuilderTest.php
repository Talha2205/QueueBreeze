<?php

namespace Tests\Unit;

use App\Services\Notifications\WhatsAppLinkBuilder;
use PHPUnit\Framework\TestCase;

class WhatsAppLinkBuilderTest extends TestCase
{
    public function test_builds_a_whatsapp_web_link_with_the_message_encoded(): void
    {
        $this->assertSame(
            'https://web.whatsapp.com/send?phone=923001234567&text=Token%20A001%2C%20come%20in%20%26%20sit%0Anow',
            (new WhatsAppLinkBuilder)->build('+923001234567', "Token A001, come in & sit\nnow"),
        );
    }

    public function test_desktop_app_link(): void
    {
        $this->assertSame(
            'whatsapp://send?phone=923001234567&text=Hi%20there',
            (new WhatsAppLinkBuilder)->build('+923001234567', 'Hi there', desktop: true),
        );
    }

    public function test_urdu_text_is_percent_encoded(): void
    {
        $this->assertSame('https://web.whatsapp.com/send?phone=923001234567&text='.rawurlencode('آپ کی باری'), (new WhatsAppLinkBuilder)->build('+923001234567', 'آپ کی باری'));
    }
}
