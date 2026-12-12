<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class EnvironmentDefaultsTest extends TestCase
{
    public function test_fresh_installs_run_in_the_clinics_timezone(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertMatchesRegularExpression('/^APP_TIMEZONE=Asia\/Karachi$/m', file_get_contents($root.'/.env.example'));
        $this->assertStringContainsString("env('APP_TIMEZONE', 'Asia/Karachi')", file_get_contents($root.'/config/app.php'));
    }
}
