<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_is_public_and_links_to_login(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke SILAKES');
    }
}
