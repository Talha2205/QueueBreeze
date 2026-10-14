<?php

namespace Tests\Unit;

use App\Services\Queue\WaitTimeCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WaitTimeCalculatorTest extends TestCase
{
    public static function ranges(): array
    {
        return [
            'nobody ahead' => [0, 10, 25, [0, 0]],
            'three ahead at ten minutes' => [3, 10, 25, [30, 40]],
            'rounds to five minutes' => [1, 12, 25, [10, 15]],
            'zero buffer' => [2, 10, 0, [20, 20]],
        ];
    }

    #[DataProvider('ranges')]
    public function test_range(int $ahead, int $avg, int $buffer, array $expected): void
    {
        $this->assertSame($expected, (new WaitTimeCalculator())->range($ahead, $avg, $buffer));
    }

    public function test_format(): void
    {
        $calculator = new WaitTimeCalculator();

        $this->assertSame("You're next", $calculator->format(0, 0));
        $this->assertSame('about 20 minutes', $calculator->format(20, 20));
        $this->assertSame('30–40 minutes', $calculator->format(30, 40));
    }
}
