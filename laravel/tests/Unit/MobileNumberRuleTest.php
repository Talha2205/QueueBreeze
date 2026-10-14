<?php

namespace Tests\Unit;

use App\Rules\MobileNumber;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MobileNumberRuleTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'dashed local' => ['0300-1234567', true],
            'international' => ['+92 300 1234567', true],
            'bare national' => ['3001234567', true],
            'landline' => ['042 35000000', false],
            'too short' => ['0300123', false],
            'letters' => ['0300abc4567', false],
        ];
    }

    #[DataProvider('numbers')]
    public function test_validates_pakistani_mobiles(string $phone, bool $valid): void
    {
        $validator = Validator::make(['phone' => $phone], ['phone' => [new MobileNumber('PK', 'Bad number.')]]);

        $this->assertSame($valid, $validator->passes());
        if (! $valid) {
            $this->assertSame('Bad number.', $validator->errors()->first('phone'));
        }
    }

    public function test_uses_the_clinic_country_for_local_numbers(): void
    {
        $this->assertTrue(Validator::make(['phone' => '07400 123456'], ['phone' => [new MobileNumber('GB', 'x')]])->passes());
        $this->assertFalse(Validator::make(['phone' => '07400 123456'], ['phone' => [new MobileNumber('PK', 'x')]])->passes());
    }
}
