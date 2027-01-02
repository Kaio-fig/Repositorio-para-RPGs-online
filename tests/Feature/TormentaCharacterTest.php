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
            ->where('mechanics->circle', 2)->whereIn('mechanics->tradition', ['arcane', 'universal'])->firstOrFail()->id;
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
            ->where('mechanics->circle', 1)->whereIn('mechanics->tradition', ['arcane', 'universal'])->limit(8)->pluck('id')->all();
        $data['spell_ids'][] = CatalogEntry::where('game_system_id', $this->systemId)->where('entry_type', 'spell')
            ->where('mechanics->circle', 2)->whereIn('mechanics->tradition', ['arcane', 'universal'])->firstOrFail()->id;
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
    public function test_power_catalog_is_repeatable_and_preserves_characters_and_homebrew(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->post(route('characters.store'), $this->warrior())->assertSessionHasNoErrors();
        $character = Character::firstOrFail();
        $before = $character->powers()->pluck('catalog_entries.id')->sort()->values()->all();
        $homebrew = CatalogEntry::create([
            'game_system_id' => $this->systemId, 'owner_id' => $user->id,
            'entry_type' => 'general_power', 'name' => 'Poder de teste',
            'search_name' => 'poderdeteste', 'is_homebrew' => true,
        ]);
        $ids = CatalogEntry::where('game_system_id', $this->systemId)->orderBy('id')->pluck('id')->all();
        $this->seed(\Database\Seeders\TormentaCatalogSeeder::class);
        $this->assertSame($ids, CatalogEntry::where('game_system_id', $this->systemId)->orderBy('id')->pluck('id')->all());
        $this->assertNotNull($homebrew->fresh());
        $this->assertSame($before, $character->powers()->pluck('catalog_entries.id')->sort()->values()->all());
        $catalog = json_decode(file_get_contents(database_path('seeders/data/t20_powers_basic.json')), true);
        $this->assertCount(460, $catalog);
        $this->assertEquals(['class_power' => 298, 'general_power' => 68, 'granted_power' => 72, 'tormenta_power' => 22],
            array_count_values(array_column($catalog, 'entry_type')));
        foreach ($catalog as $entry) {
            $this->assertNotEmpty($entry['summary']);
            $this->assertGreaterThan(0, $entry['source_page']);
        }
    }

    public function test_heroes_arsenal_has_spells_prices_and_blocks_reference_items(): void
    {
        $source = \App\Models\RuleSource::where('game_system_id', $this->systemId)
            ->where('name', 'Heróis de Arton')->firstOrFail();
        $entries = CatalogEntry::where('rule_source_id', $source->id)->get();
        $this->assertCount(22, $entries->where('entry_type', 'spell'));
        $spell = $entries->firstWhere('name', 'Armadura Elemental');
        $this->assertSame('arcane', $spell->mechanics['tradition']);
        $this->assertSame(1, $spell->mechanics['circle']);
        $artifact = $entries->firstWhere('name', 'O Kailash (Heróis — Artefato)');
        $priced = $entries->firstWhere('name', 'Adaga da Bruma (Heróis — Item mágico)');
        $this->assertTrue($artifact->mechanics['reference_only']);
        $this->assertSame(27000, $priced->mechanics['price']);
        $this->actingAs(User::factory()->create());
        $data = $this->warrior();
        $data['item_ids'] = [$priced->id];
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors();
        $data['item_ids'] = [$artifact->id];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('item_ids');
    }

    public function test_other_heroes_powers_respect_race_and_unimplemented_rules(): void
    {
        $source = \App\Models\RuleSource::where('game_system_id', $this->systemId)
            ->where('name', 'Heróis de Arton')->firstOrFail();
        $entries = CatalogEntry::where('rule_source_id', $source->id)->get();
        $other = $entries->filter(fn ($e) => isset($e->mechanics['supplement']) && isset($e->mechanics['category'])
            && $e->entry_type !== 'class_power');
        $this->assertCount(339, $other);
        $elf = $other->first(fn ($e) => ($e->mechanics['base_name'] ?? '') === 'Arquearia Élfica');
        $context = ['race' => 'Elfo', 'class' => 'Guerreiro', 'level' => 5, 'attributes' => [],
            'skills' => [], 'powers' => [], 'path' => null, 'circle' => 0, 'deity' => null,
            'proficiencies' => [], 'spells' => [], 'tormenta_count' => 0];
        $this->assertNotNull($elf);
        $this->assertTrue(\App\Services\TormentaPowerRules::eligible($elf, $context));
        $this->assertFalse(\App\Services\TormentaPowerRules::eligible($elf, array_merge($context, ['race' => 'Humano'])));
        $group = $other->first(fn ($e) => ($e->mechanics['category'] ?? '') === 'group');
        $this->assertFalse(\App\Services\TormentaPowerRules::eligible($group, $context));
        $before = $other->pluck('id')->sort()->values()->all();
        $this->seed(\Database\Seeders\TormentaCatalogSeeder::class);
        $after = CatalogEntry::where('rule_source_id', $source->id)->whereIn('id', $before)->pluck('id')->sort()->values()->all();
        $this->assertSame($before, $after);
    }

    public function test_heroes_catalog_is_separate_idempotent_and_checks_class_level_and_skills(): void
    {
        $source = \App\Models\RuleSource::where('game_system_id', $this->systemId)
            ->where('name', 'Heróis de Arton')->firstOrFail();
        $entries = CatalogEntry::where('rule_source_id', $source->id)->get();
        $this->assertCount(288, $entries->where('entry_type', 'class_power'));
        $this->assertCount(14, $entries->where('entry_type', 'class'));
        foreach ($entries as $entry) {
            $this->assertGreaterThan(0, $entry->source_page);
            $this->assertNotEmpty($entry->summary);
        }
        $before = $entries->pluck('id')->sort()->values()->all();
        $this->seed(\Database\Seeders\TormentaCatalogSeeder::class);
        $this->assertSame($before, CatalogEntry::where('rule_source_id', $source->id)->pluck('id')->sort()->values()->all());

        $power = $entries->firstWhere('name', 'Agrilhoar os Caídos (Heróis — Arcanista)');
        $context = ['class' => 'Arcanista', 'level' => 3, 'attributes' => [], 'skills' => [],
            'powers' => [], 'path' => 'mago', 'circle' => 1, 'deity' => null,
            'proficiencies' => [], 'spells' => [], 'tormenta_count' => 0];
        $this->assertTrue(\App\Services\TormentaPowerRules::eligible($power, $context));
        $this->assertFalse(\App\Services\TormentaPowerRules::eligible($power, array_merge($context, ['level' => 2])));
        $this->assertFalse(\App\Services\TormentaPowerRules::eligible($power, array_merge($context, ['class' => 'Guerreiro'])));
        $skillPower = $entries->firstWhere('name', 'Magia Performática (Heróis — Arcanista)');
        $context['attributes'] = ['charisma' => 1];
        $this->assertFalse(\App\Services\TormentaPowerRules::eligible($skillPower, $context));
        $resound = $entries->firstWhere('name', 'Ressoar (Heróis — Bardo)');
        $bard = array_merge($context, ['class' => 'Bardo', 'level' => 16]);
        $this->assertFalse(\App\Services\TormentaPowerRules::eligible($resound, $bard));
        $bard['level'] = 17;
        $this->assertTrue(\App\Services\TormentaPowerRules::eligible($resound, $bard));
        $variant = $entries->firstWhere('name', 'Inovador');
        $this->assertTrue($variant->mechanics['reference_only']);

        $context['skills'] = ['Atuação'];
        $this->assertTrue(\App\Services\TormentaPowerRules::eligible($skillPower, $context));
    }

    public function test_power_prerequisites_and_origin_restrictions_are_enforced(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->warrior();
        $data['level'] = 2;
        $data['power_ids'] = [$this->id('general_power', 'Quebrar Aprimorado')];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('power_ids');
        $data['power_ids'] = [$this->id('general_power', 'Estoico')];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('power_ids');
        $data['level'] = 3;
        $data['power_ids'] = $this->ids('general_power', ['Ataque Poderoso', 'Quebrar Aprimorado']);
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors();
    }

    public function test_granted_power_must_match_deity_and_tormenta_prerequisites_are_checked(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->warrior();
        $data['deity'] = 'Arsenal';
        $data['granted_power_ids'] = [$this->id('granted_power', 'Coragem Total')];
        $data['level'] = 2;
        $data['power_ids'] = [$this->id('tormenta_power', 'Armamento Aberrante')];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('power_ids');
        $data['power_ids'] = [$this->id('tormenta_power', 'Antenas')];
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors();
        $data['granted_power_ids'] = [$this->id('granted_power', 'Visão nas Trevas')];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('power_ids');
    }

    public function test_basic_spell_catalog_and_equipment_modifications(): void
    {
        $this->actingAs(User::factory()->create());
        $spell = CatalogEntry::where('game_system_id', $this->systemId)->where('entry_type', 'spell')->whereHas('source', fn ($q) => $q->where('is_core', true));
        $this->assertSame(196, $spell->count());
        $this->assertSame('universal', $spell->where('name', 'Dissipar Magia')->firstOrFail()->mechanics['tradition']);
        $this->assertSame(3, $spell->where('name', 'Dissipar Magia')->firstOrFail()->mechanics['mana_cost']);
        $data = $this->warrior();
        $item = $this->id('item', 'Espada Longa');
        $data['item_ids'] = [$item];
        $data['item_modifications'] = [$item => [$this->id('item_modification', 'Ajustada')]];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('item_modifications');
        $data['item_modifications'] = [$item => [$this->id('item_modification', 'Pungente')]];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('item_modifications');
        $data['item_modifications'] = [$item => $this->ids('item_modification', ['Certeira', 'Pungente'])];
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $saved = Character::firstOrFail()->items()->firstOrFail();
        $this->assertSame(2, $saved->modifications()->count());
        $this->assertSame(3015.0, \App\Services\TormentaEquipmentRules::price($saved->entry, $saved->modifications));
        $this->get(route('characters.edit', Character::firstOrFail()))->assertOk();
    }

    public function test_cleric_uses_divine_spells_and_validates_modification_references(): void
    {
        $this->actingAs(User::factory()->create());
        $data = $this->warrior();
        $data['class_entry_id'] = $this->id('class', 'Clérigo');
        $data['casting_path'] = 'divina';
        $data['deity'] = 'Arsenal';
        $data['granted_power_ids'] = $this->ids('granted_power', ['Conjurar Arma', 'Coragem Total']);
        $data['class_skill_ids'] = $this->ids('skill', ['Religião', 'Vontade', 'Cura', 'Fortitude']);
        $data['spell_ids'] = $this->ids('spell', ['Curar Ferimentos', 'Bênção', 'Proteção Divina']);
        $bad = $data;
        $bad['spell_ids'][0] = $this->id('spell', 'Adaga Mental');
        $this->post(route('characters.store'), $bad)->assertSessionHasErrors('spell_ids');
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors()->assertRedirect();

        $item = $this->id('item', 'Cajado arcano');
        $mod = $this->id('item_modification', 'Harmonizado');
        $data['item_ids'] = [$item];
        $data['item_modifications'] = [$item => [$mod]];
        $data['item_modification_choices'] = [$item => [$mod => '999999']];
        $this->post(route('characters.store'), $data)->assertSessionHasErrors('item_modification_choices');
        $data['item_modification_choices'] = [$item => [$mod => (string) $this->id('spell', 'Curar Ferimentos')]];
        $this->post(route('characters.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->get(route('characters.show', Character::latest('id')->firstOrFail()))->assertOk()->assertSee('Harmonizado')->assertSee('Curar Ferimentos');
    }

}
