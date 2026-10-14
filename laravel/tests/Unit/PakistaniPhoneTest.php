<?php

namespace Tests\Unit;

use App\Support\PakistaniPhone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PakistaniPhoneTest extends TestCase
{
    public static function inputs(): array
    {
        return [
            'local with space' => ['0300 1234567', '+923001234567'],
            'local with dash' => ['0300-1234567', '+923001234567'],
            'international plus' => ['+92 300 1234567', '+923001234567'],
            'international 0092' => ['00923001234567', '+923001234567'],
            'bare national' => ['3001234567', '+923001234567'],
            'landline rejected' => ['042 35000000', null],
            'too short' => ['0300123456', null],
            'letters rejected' => ['0300abc4567', null],
            'empty' => ['', null],
        ];
    }

    #[DataProvider('inputs')]
    public function test_normalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, PakistaniPhone::normalize($input));
    }

    public function test_mask_hides_middle_digits(): void
    {
        $this->assertSame('+92 3XX XXX X567', PakistaniPhone::mask('+923001234567'));
    }

    public function test_format_groups_digits(): void
    {
        $this->assertSame('+92 300 123 4567', PakistaniPhone::format('+923001234567'));
    }
}
