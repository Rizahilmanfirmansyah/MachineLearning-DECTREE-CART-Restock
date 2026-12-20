<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuidePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_route_requires_authentication(): void
    {
        $this->get('/guide')->assertRedirect(route('login'));
    }

    public function test_guide_page_renders_sections_and_quick_links(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/guide')
            ->assertOk()
            ->assertSee('Panduan Aplikasi')
            ->assertSee('Ringkasan Alur Sistem')
            ->assertSee('Tautan Cepat')
            ->assertSee('Panduan per Menu')
            ->assertSee('Products')
            ->assertSee('Datasets')
            ->assertSee('Models')
            ->assertSee('Tree')
            ->assertSee('Predict');
    }
}
