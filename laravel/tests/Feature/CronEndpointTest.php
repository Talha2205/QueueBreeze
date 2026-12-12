<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_close_day_is_closed_when_no_secret_is_configured()
    {
        config(['services.cron.secret' => null]);

        $this->get('/cron/close-day')->assertUnauthorized();
    }

    public function test_close_day_rejects_a_wrong_secret()
    {
        config(['services.cron.secret' => 'right']);

        $this->withHeader('Authorization', 'Bearer wrong')->get('/cron/close-day')->assertUnauthorized();
    }

    public function test_close_day_runs_the_command_with_the_right_secret()
    {
        config(['services.cron.secret' => 'right']);

        $this->withHeader('Authorization', 'Bearer right')
            ->get('/cron/close-day')
            ->assertOk()
            ->assertJson(['exit_code' => 0]);
    }

    public function test_migrate_rejects_requests_without_the_secret()
    {
        config(['services.cron.secret' => 'right']);

        $this->post('/cron/migrate')->assertUnauthorized();
    }

    public function test_migrate_runs_with_the_right_secret()
    {
        config(['services.cron.secret' => 'right']);

        $this->withHeader('Authorization', 'Bearer right')
            ->post('/cron/migrate')
            ->assertOk()
            ->assertJson(['exit_code' => 0]);
    }
}
