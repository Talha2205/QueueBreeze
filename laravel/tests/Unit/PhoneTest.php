<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public static function inputs(): array
    {
        return [
            'pk local with space' => ['0300 1234567', 'PK', '+923001234567'],
            'pk local with dash' => ['0300-1234567', 'PK', '+923001234567'],
            'pk international plus' => ['+92 300 1234567', 'PK', '+923001234567'],
            'pk international 0092' => ['00923001234567', 'PK', '+923001234567'],
            'pk bare national' => ['3001234567', 'PK', '+923001234567'],
            'pk landline rejected' => ['042 35000000', 'PK', null],
            'too short' => ['0300123456', 'PK', null],
            'letters rejected' => ['0300abc4567', 'PK', null],
            'empty' => ['', 'PK', null],
            'uk mobile with plus, any clinic country' => ['+44 7400 123456', 'PK', '+447400123456'],
            'uk local mobile for a uk clinic' => ['07400 123456', 'GB', '+447400123456'],
            'us number' => ['+1 (415) 555-2671', 'PK', '+14155552671'],
            'india local for an indian clinic' => ['98765 43210', 'IN', '+919876543210'],
            'uae mobile' => ['+971 50 123 4567', 'PK', '+971501234567'],
        ];
    }

    #[DataProvider('inputs')]
    public function test_normalize(string $input, string $region, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input, $region));
    }

    public static function pakistaniFormats(): array
    {
        return [
            'dashed local' => ['0300-1234567'],
            'international with spaces' => ['+92 300 1234567'],
            'bare national' => ['3001234567'],
        ];
    }

    #[DataProvider('pakistaniFormats')]
    public function test_digits_gives_the_international_number_without_plus(string $input): void
    {
        $this->assertSame('923001234567', Phone::digits(Phone::normalize($input, 'PK')));
    }

    public function test_mask_hides_middle_digits(): void
    {
        $this->assertSame('+92 3XX XXXX567', Phone::mask('+923001234567'));
        $this->assertSame('+44 7XXX XXX456', Phone::mask('+447400123456'));
    }

    public function test_format_uses_the_international_layout(): void
    {
        $this->assertSame('+92 300 1234567', Phone::format('+923001234567'));
        $this->assertSame('+1 415-555-2671', Phone::format('+14155552671'));
    }

    public function test_calling_code(): void
    {
        $this->assertSame(92, Phone::callingCode('PK'));
        $this->assertSame(44, Phone::callingCode('gb'));
    }
}
