<?php

namespace Tests\Feature;

use App\Models\CatalogEntry;
use App\Models\Character;
use App\Models\GameSystem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TormentaCharacterTest extends TestCase
{
    use RefreshDatabase;

    private int $systemId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->systemId = GameSystem::forCode('T20')->id;
    }

    private function id(string $type, string $name): int
    {
        return CatalogEntry::where('game_system_id', $this->systemId)
            ->where('entry_type', $type)->where('name', $name)->firstOrFail()->id;
    }

    private function ids(string $type, array $names): array
    {
        return array_map(fn ($name) => $this->id($type, $name), $names);
    }

    private function warrior(): array
    {
        return [
            'system' => 'T20', 'name' => 'Arden', 'level' => 1,
            'race_entry_id' => $this->id('race', 'Humano'),
            'class_entry_id' => $this->id('class', 'Guerreiro'),
            'origin_entry_id' => $this->id('origin', 'Soldado'),
            'attributes' => ['strength' => 0, 'dexterity' => 0, 'constitution' => 1, 'intelligence' => 0, 'wisdom' => 0, 'charisma' => 0],
            'human_bonus' => ['strength', 'dexterity', 'charisma'],
            'class_skill_ids' => $this->ids('skill', ['Luta', 'Fortitude', 'Atletismo', 'Iniciativa']),
            'race_benefit_ids' => $this->ids('skill', ['Acrobacia', 'Percepção']),
            'origin_benefit_ids' => [$this->id('skill', 'Guerra'), $this->id('general_power', 'Influência Militar')],
            'item_ids' => [$this->id('item', 'Espada Longa')],
        ];
    }

    public function test_create_show_and_edit_preserves_system_and_calculates_resources(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get(route('characters.create', ['system' => 'T20']))->assertOk()->assertSee('Guerreiro')->assertSee('Tormenta20');
        $data = $this->warrior();
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $character = Character::firstOrFail();
        $this->assertNull($character->nex);
        $this->assertSame(21, $character->current_hp);
        $this->assertSame(3, (int) $character->tormentaDetails->current_mana);
        $this->get(route('characters.show', $character))->assertOk()->assertSee('Arden')->assertSee('Espada Longa');
        $this->get(route('characters.edit', $character))->assertOk()->assertSee('Editar ficha');

        $data['level'] = 5;
        $data['power_ids'] = $this->ids('general_power', ['Vitalidade', 'Sortudo', 'Surto Heroico', 'Ataque Poderoso']);
        $this->put(route('characters.update', $character), $data)->assertSessionHasNoErrors()->assertRedirect();
        $character->refresh();
        $this->assertSame(5, $character->tormentaDetails->level);
        $this->assertSame(4, $character->powers()->where('entry_type', 'general_power')->count() - 1);
        $this->get(route('characters.show', $character))->assertOk()->assertSee('21 / 50')->assertSee('3 / 15');
        $this->actingAs(User::factory()->create())->get(route('characters.show', $character))->assertNotFound();
    }

    public function test_mage_requires_valid_spells_and_memorization(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->warrior();
        $data['class_entry_id'] = $this->id('class', 'Arcanista');
        $data['casting_path'] = 'mago';
        $data['attributes']['constitution'] = 0;
        $data['attributes']['intelligence'] = 1;
        $data['human_bonus'] = ['intelligence', 'constitution', 'dexterity'];
        $data['class_skill_ids'] = $this->ids('skill', ['Misticismo', 'Vontade', 'Conhecimento', 'Diplomacia']);
        $data['bonus_skill_ids'] = $this->ids('skill', ['Atletismo', 'Reflexos']);
        $data['spell_ids'] = $this->ids('spell', ['Adaga Mental', 'Alarme', 'Amedrontar', 'Armadura Arcana']);
        $data['memorized_spell_ids'] = array_slice($data['spell_ids'], 0, 2);
        $bad = $data;
        $bad['spell_ids'][3] = CatalogEntry::where('game_system_id', $this->systemId)->where('entry_type', 'spell')
            ->where('mechanics->circle', 2)->firstOrFail()->id;
        $this->post(route('characters.store'), $bad)->assertSessionHasErrors('spell_ids');
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $character = Character::firstOrFail();
        $this->assertSame(4, $character->spells()->count());
        $this->assertSame(8, (int) $character->tormentaDetails->current_mana);
        $this->assertSame(9, $character->current_hp);
    }

    public function test_training_bonus_changes_at_t20_tier_boundaries(): void
    {
        $calculator = app(\App\Services\TormentaResourceCalculator::class);
        foreach ([1 => 2, 6 => 2, 7 => 4, 14 => 4, 15 => 6, 20 => 6] as $level => $bonus) {
            $this->assertSame($bonus, $calculator->trainingBonus($level));
        }
    }

    public function test_elf_mage_at_level_five_uses_racial_mana_and_second_circle(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->warrior();
        $data['race_entry_id'] = $this->id('race', 'Elfo');
        $data['class_entry_id'] = $this->id('class', 'Arcanista');
        $data['casting_path'] = 'mago';
        $data['level'] = 5;
        $data['human_bonus'] = [];
        $data['race_benefit_ids'] = [];
        $data['class_skill_ids'] = $this->ids('skill', ['Misticismo', 'Vontade', 'Conhecimento', 'Diplomacia']);
        $data['bonus_skill_ids'] = $this->ids('skill', ['Atletismo', 'Reflexos']);
        $data['power_ids'] = [...$this->ids('general_power', ['Sortudo', 'Surto Heroico', 'Lobo Solitário']), $this->id('class_power', 'Arcano de Batalha')];
        $data['spell_ids'] = CatalogEntry::where('game_system_id', $this->systemId)->where('entry_type', 'spell')
            ->where('mechanics->circle', 1)->limit(8)->pluck('id')->all();
        $data['spell_ids'][] = CatalogEntry::where('game_system_id', $this->systemId)->where('entry_type', 'spell')
            ->where('mechanics->circle', 2)->firstOrFail()->id;
        $data['memorized_spell_ids'] = array_slice($data['spell_ids'], 0, 4);
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $character = Character::firstOrFail();
        $this->assertSame(16, $character->current_hp);
        $this->assertSame(37, (int) $character->tormentaDetails->current_mana);
        $this->get(route('characters.show', $character))->assertOk()->assertSee('Tormenta20');
    }

    public function test_rejects_other_system_duplicates_and_missing_prerequisites(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->warrior();
        $data['race_entry_id'] = CatalogEntry::where('game_system_id', GameSystem::forCode('OP')->id)->firstOrFail()->id;
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('system');
        $data = $this->warrior();
        $data['race_benefit_ids'][0] = $data['class_skill_ids'][0];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('power_ids');
        $data = $this->warrior();
        $data['level'] = 2;
        $data['power_ids'] = [$this->id('class_power', 'Ambidestria')];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('power_ids');
        $this->assertDatabaseCount('characters', 0);
    }
}
