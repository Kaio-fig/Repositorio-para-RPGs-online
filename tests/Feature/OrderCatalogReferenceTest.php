<?php

namespace Tests\Feature;

use App\Models\CatalogEntry;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCatalogReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_rituals_use_the_circles_and_pages_from_the_rulebook(): void
    {
        $this->seed(GameCatalogSeeder::class);

        foreach ([
            'Alterar Destino' => [4, 124],
            'Aprimorar Físico' => [2, 125],
            'Dissipar Ritual' => [3, 130],
            'Velocidade Mortal' => [2, 142],
        ] as $name => [$circle, $page]) {
            $entry = CatalogEntry::where('entry_type', 'ritual')->where('name', $name)->firstOrFail();
            $this->assertSame($circle, $entry->requirements['circle']);
            $this->assertSame($page, $entry->source_page);
        }

        $this->assertDatabaseMissing('catalog_entries', ['entry_type' => 'ritual', 'name' => 'Interrogar']);
    }

    public function test_survivor_supplement_choices_use_the_published_names_and_requirements(): void
    {
        $this->seed(GameCatalogSeeder::class);

        $power = CatalogEntry::where('entry_type', 'trail_power')->where('name', 'Estudante Dedicado')->firstOrFail();
        $this->assertSame('Bibliotecário', $power->requirements['trail']);
        $this->assertSame(33, $power->source_page);

        $general = CatalogEntry::where('entry_type', 'general_power')->where('name', 'Acrobático')->firstOrFail();
        $this->assertSame('Agi 1', $general->requirements['text']);
    }
}
