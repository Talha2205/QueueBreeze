<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'admin'])->get('/__admin-probe', fn () => 'ok');
    }

    public function test_receptionist_is_forbidden_from_admin_routes()
    {
        $this->actingAs(User::factory()->create())->get('/__admin-probe')->assertForbidden();
    }

    public function test_admin_can_open_admin_routes()
    {
        $this->actingAs(User::factory()->admin()->create())->get('/__admin-probe')->assertOk();
    }
}
