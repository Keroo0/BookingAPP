<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_page_loads_without_database(): void
    {
        $this->withoutVite()->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Home'));
    }

    public function test_component_preview_loads_without_database(): void
    {
        $this->withoutVite()->get('/preview/components')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Components'));
    }

    public function test_layout_preview_loads_without_database(): void
    {
        $this->withoutVite()->get('/preview/layout')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('LayoutPreview'));
    }
}
