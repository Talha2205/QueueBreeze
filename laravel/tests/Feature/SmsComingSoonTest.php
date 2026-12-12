<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** While no SMS gateway is set up, SMS is shown as "coming soon" and refused everywhere. */
class SmsComingSoonTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.android_sms.available' => false]);

        $this->user = User::factory()->create();
        $this->doctor = Doctor::factory()->for($this->user->clinic)->create(['token_prefix' => 'A']);
    }

    public function test_pages_are_told_sms_is_not_available()
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('smsAvailable', false));

        config(['services.android_sms.available' => true]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('smsAvailable', true));
    }

    public function test_patients_cannot_choose_sms()
    {
        $join = fn (string $channel) => $this->post('/join', [
            'doctor_id' => $this->doctor->id,
            'name' => 'Usman Tariq',
            'phone' => '0300 1234567',
            'channel' => $channel,
            'website' => '',
        ]);

        $join('SMS')->assertSessionHasErrors(['channel' => 'SMS updates are coming soon. Please choose WhatsApp.']);
        $this->assertSame(0, QueueEntry::count());

        $join('WHATSAPP')->assertSessionHasNoErrors();
        $this->assertSame(1, QueueEntry::count());
    }

    public function test_staff_cannot_add_a_walk_in_with_sms()
    {
        $this->actingAs($this->user)->post("/doctors/{$this->doctor->id}/walk-in", [
            'name' => 'Walk In',
            'phone' => '0300 1234567',
            'channel' => 'SMS',
        ])->assertSessionHasErrors('channel');

        $this->assertSame(0, QueueEntry::count());
    }

    public function test_staff_cannot_send_an_sms_by_hand()
    {
        $this->actingAs($this->user)->post('/notifications', [
            'recipient_type' => 'phone',
            'phone' => '0300 1234567',
            'channel' => 'SMS',
            'body' => 'Clinic closes early today.',
        ])->assertSessionHasErrors('channel');

        $this->assertSame(0, NotificationLog::count());
    }

    public function test_sms_is_available_by_default_only_with_the_android_gateway()
    {
        $this->assertFalse($this->availableFor(['SMS_DRIVER' => 'log']));
        $this->assertTrue($this->availableFor(['SMS_DRIVER' => 'android']));
        $this->assertTrue($this->availableFor(['SMS_DRIVER' => 'log', 'SMS_AVAILABLE' => 'true']));
    }

    /** Evaluates config/services.php with the given environment, without the test suite's SMS_AVAILABLE. */
    private function availableFor(array $env): bool
    {
        $saved = ['SMS_DRIVER' => getenv('SMS_DRIVER'), 'SMS_AVAILABLE' => getenv('SMS_AVAILABLE')];

        try {
            foreach (['SMS_DRIVER', 'SMS_AVAILABLE'] as $key) {
                $value = $env[$key] ?? null;
                $value === null ? putenv($key) : putenv("{$key}={$value}");
                if ($value === null) {
                    unset($_ENV[$key], $_SERVER[$key]);
                } else {
                    $_ENV[$key] = $_SERVER[$key] = $value;
                }
            }

            return (require config_path('services.php'))['android_sms']['available'];
        } finally {
            foreach ($saved as $key => $value) {
                $value === false ? putenv($key) : putenv("{$key}={$value}");
                if ($value === false) {
                    unset($_ENV[$key], $_SERVER[$key]);
                } else {
                    $_ENV[$key] = $_SERVER[$key] = $value;
                }
            }
        }
    }
}
