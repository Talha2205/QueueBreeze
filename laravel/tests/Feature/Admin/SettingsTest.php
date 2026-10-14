<?php

namespace Tests\Feature\Admin;

use App\Enums\NotificationMode;
use App\Enums\PriorityRule;
use App\Enums\RecallPlacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'City Care Clinic',
            'address' => '12 Main Boulevard',
            'phone' => '+92 42 3500 0000',
            'country' => 'PK',
            'notify_threshold' => 4,
            'priority_rule' => 'AFTER_N',
            'priority_after_n' => 2,
            'recall_placement' => 'AFTER_CURRENT',
            'prefer_checked_in' => false,
            'wait_range_buffer_percent' => 30,
            'notification_mode' => 'live',
        ];
    }

    public function test_settings_page_shows_current_values_and_provider_status(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/settings')->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings')
            ->where('clinic.notification_mode', 'log')
            ->where('providers.twilio', false)
            ->where('providers.firebase', false));
    }

    public function test_firebase_status_understands_relative_credentials_paths(): void
    {
        $relative = 'storage/app/firebase-test-'.uniqid().'.json';
        file_put_contents(base_path($relative), '{}');
        config(['firebase.projects.app.credentials' => $relative]);
        $cwd = getcwd();
        chdir(public_path());

        try {
            $this->actingAs(User::factory()->admin()->create())->get('/admin/settings')
                ->assertInertia(fn (Assert $page) => $page->where('providers.firebase', true));
        } finally {
            chdir($cwd);
            unlink(base_path($relative));
        }
    }

    public function test_admin_updates_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings', $this->payload())->assertRedirect('/admin/settings')->assertSessionHas('success', 'Clinic settings saved.');

        $clinic = $admin->clinic->fresh();
        $this->assertSame(4, $clinic->notify_threshold);
        $this->assertSame(PriorityRule::AFTER_N, $clinic->priority_rule);
        $this->assertSame(RecallPlacement::AFTER_CURRENT, $clinic->recall_placement);
        $this->assertFalse($clinic->prefer_checked_in);
        $this->assertSame(NotificationMode::LIVE, $clinic->notification_mode);
    }

    public function test_settings_are_validated(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put('/admin/settings', $this->payload(['notify_threshold' => 0, 'wait_range_buffer_percent' => 101, 'notification_mode' => 'carrier-pigeon']))
            ->assertSessionHasErrors(['notify_threshold', 'wait_range_buffer_percent', 'notification_mode']);
    }

    public function test_receptionist_cannot_change_settings(): void
    {
        $this->actingAs(User::factory()->create())->put('/admin/settings', $this->payload())->assertForbidden();
    }
}
