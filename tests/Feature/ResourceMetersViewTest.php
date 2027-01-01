<?php

namespace Tests\Feature;

use Tests\TestCase;

class ResourceMetersViewTest extends TestCase
{
    public function test_standard_resources_show_health_energy_and_sanity(): void
    {
        $view = $this->view('characters.resource-meters', [
            'mode' => 'pe_sanidade',
            'values' => ['hp' => 20, 'pe' => 5, 'sanity' => 12],
        ]);

        $view->assertSee('Vida')->assertSee('Energia')->assertSee('Sanidade')
            ->assertSee('20')->assertSee('5')->assertSee('12')
            ->assertSee('data-resource="pd"  hidden', false);
    }

    public function test_pd_mode_shows_determination_and_hides_energy_and_sanity(): void
    {
        $view = $this->view('characters.resource-meters', [
            'mode' => 'pd',
            'values' => ['hp' => 20, 'pd' => 8],
        ]);

        $view->assertSee('Determinação')->assertSee('8')
            ->assertSee('data-resource="pe"  hidden', false)
            ->assertSee('data-resource="sanity"  hidden', false)
            ->assertDontSee('data-resource="pd"  hidden', false);
    }
}
