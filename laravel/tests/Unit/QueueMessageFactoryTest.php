<?php

namespace Tests\Unit;

use App\Enums\NotificationType;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Services\Notifications\QueueMessageFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QueueMessageFactoryTest extends TestCase
{
    use RefreshDatabase;

    private function entry(): QueueEntry
    {
        $doctor = Doctor::factory()->create(['name' => 'Dr. Ayesha Khan', 'token_prefix' => 'A']);

        return QueueEntry::factory()->for($doctor)->create(['token_number' => 'A007']);
    }

    public function test_joined_message_includes_position_wait_and_tracking_link(): void
    {
        $entry = $this->entry();

        $message = app(QueueMessageFactory::class)->build($entry, NotificationType::JOINED, 3, '20–25 minutes');

        $this->assertSame(
            'QueueBreeze: Token A007 confirmed with Dr. Ayesha Khan. You are 3rd in line. Estimated wait: 20–25 minutes. Track your token: '.url('/q/'.$entry->public_id),
            $message,
        );
    }

    public function test_approaching_message(): void
    {
        $this->assertSame(
            'Your turn is approaching. You are currently 2nd in line. Please return to the clinic. Token A007.',
            app(QueueMessageFactory::class)->build($this->entry(), NotificationType::APPROACHING, 2, ''),
        );
    }

    public function test_called_message(): void
    {
        $this->assertSame(
            "Token A007, please proceed to Dr. Ayesha Khan's room.",
            app(QueueMessageFactory::class)->build($this->entry(), NotificationType::CALLED, 0, ''),
        );
    }

    public static function ordinals(): array
    {
        return [[1, '1st'], [2, '2nd'], [3, '3rd'], [4, '4th'], [11, '11th'], [12, '12th'], [13, '13th'], [21, '21st'], [22, '22nd'], [111, '111th']];
    }

    #[DataProvider('ordinals')]
    public function test_ordinals(int $position, string $expected): void
    {
        $message = app(QueueMessageFactory::class)->build($this->entry(), NotificationType::APPROACHING, $position, '');

        $this->assertStringContainsString("currently {$expected} in line", $message);
    }
}
