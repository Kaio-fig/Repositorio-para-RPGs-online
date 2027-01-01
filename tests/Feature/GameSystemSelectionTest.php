<?php

namespace Tests\Feature;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use App\Models\RuleSource;
use App\Models\User;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameSystemSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_filters_by_system_and_owner(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $op = GameSystem::where('code', 'OP')->firstOrFail();
        $t20 = GameSystem::where('code', 'T20')->firstOrFail();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $source = RuleSource::create([
            'game_system_id' => $t20->id, 'name' => 'Livro de teste T20',
            'edition' => 'Teste', 'is_core' => true,
        ]);
        CatalogEntry::create([
            'game_system_id' => $t20->id, 'rule_source_id' => $source->id,
            'entry_type' => 'item', 'name' => 'Item exclusivo T20',
            'search_name' => 'itemexclusivot20', 'is_homebrew' => false,
        ]);
        CatalogEntry::create([
            'game_system_id' => $t20->id, 'owner_id' => $other->id,
            'entry_type' => 'item', 'name' => 'Item privado alheio',
            'search_name' => 'itemprivadoalheio', 'is_homebrew' => true,
        ]);

        $this->actingAs($user)->get(route('catalog.index', ['system' => 'T20']))
            ->assertOk()->assertSee('data-system="T20"', false)->assertSee('Livro de teste T20')
            ->assertSee('Item exclusivo T20')->assertDontSee('Item privado alheio')
            ->assertDontSee('Amaldiçoar Arma');
        $this->get(route('catalog.index', ['system' => 'OP']))
            ->assertOk()->assertDontSee('Item exclusivo T20');
        $this->get(route('catalog.index', ['system' => 'OP', 'source' => $source->id]))
            ->assertSessionHasErrors('source');
    }

    public function test_system_selection_does_not_create_an_op_sheet_for_t20(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $this->actingAs(User::factory()->create());
        $this->get(route('characters.create', ['system' => 'OP']))->assertOk()->assertSee('NEX')->assertSee('data-catalog-picker="Rituais"', false)->assertSee('data-catalog-picker="Equipamento"', false);
        $this->get(route('characters.create', ['system' => 'T20']))
            ->assertOk()->assertSee('Nova ficha')->assertSee('data-catalog-picker="Magias conhecidas"', false)->assertSee('data-catalog-picker="Equipamento"', false)->assertSee('name="level"', false)->assertDontSee('name="nex"', false);
        $this->get(route('characters.create', ['system' => 'INVALID']))->assertNotFound();
        $this->get(route('catalog.index', ['system' => 'INVALID']))->assertNotFound();
        $this->post(route('characters.store'), ['system' => 'T20'])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('characters', 0);
    }
}
