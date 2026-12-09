<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_page_renders_with_expected_presentation_and_seo(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Ruhee.work | Content Writing &amp; Online Task Services', false);
        $response->assertSee('Welcome to ruhee.work');
        $response->assertSee('Reliable Help for Your Online Work');
        $response->assertSee('Practical digital services, delivered with consistency.');
        $response->assertSee('constellation-canvas');
        $response->assertSee('application/ld+json');
        $response->assertSee('og:title');
        $response->assertSee('twitter:card');
    }
}
