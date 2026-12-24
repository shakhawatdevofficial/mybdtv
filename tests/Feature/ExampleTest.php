<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_home_page_renders_the_inertia_component(): void
    {
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk()->assertInertia(
            fn (Assert $page) => $page->component('home'),
        );
    }
}
