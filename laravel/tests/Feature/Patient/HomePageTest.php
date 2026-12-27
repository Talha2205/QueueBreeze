<?php

namespace Tests\Feature\Patient;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_shows_only_the_contact_details_that_are_set(): void
    {
        config(['about' => ['team' => 'A, B', 'university' => null, 'supervisor' => '', 'email' => 'team@example.com']]);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('patient/home')
            ->where('about', ['team' => 'A, B', 'email' => 'team@example.com']));
    }
}
