<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_the_landing_page_is_publicly_reachable(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('landing'));
    }

    public function test_the_landing_page_stays_reachable_with_the_admin_panel_disabled(): void
    {
        config(['features.admin_panel' => false]);

        $this->get('/')->assertOk();
    }

    public function test_the_landing_page_does_not_query_the_database(): void
    {
        // The page is static copy. If this starts failing, something began
        // hitting the database on the highest-traffic route in the app.
        \DB::enableQueryLog();

        $this->get('/')->assertOk();

        $this->assertSame([], \DB::getQueryLog());
    }
}
