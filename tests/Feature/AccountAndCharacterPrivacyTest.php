<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\CatalogEntry;
use App\Models\GameSystem;
use App\Models\RuleSource;
use App\Models\User;
use Database\Seeders\GameCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountAndCharacterPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_person_can_create_an_account_and_is_signed_in(): void
    {
        $response = $this->post(route('register.store'), [
            'nome_usuario' => 'Jogadora',
            'email' => 'jogadora@example.test',
            'password' => 'uma-senha-forte',
            'password_confirmation' => 'uma-senha-forte',
        ]);

        $response->assertRedirect(route('characters.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('usuarios', [
            'email' => 'jogadora@example.test',
            'nome_usuario' => 'Jogadora',
        ]);
    }

    public function test_login_uses_the_existing_email_and_senha_fields(): void
    {
        $user = User::factory()->create([
            'email' => 'jogador@example.test',
            'senha' => 'uma-senha-forte',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'uma-senha-forte',
        ]);

        $response->assertRedirect(route('characters.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_user_only_sees_their_own_characters(): void
    {
        $system = GameSystem::create(['code' => 'OP', 'name' => 'Ordem Paranormal']);
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

        Character::create([
            'user_id' => $owner->id,
            'game_system_id' => $system->id,
            'name' => 'Agente da proprietária',
            'resource_mode' => 'pe_sanidade',
            'progression_mode' => 'nex_patente',
            'nex' => 5,
        ]);
        Character::create([
            'user_id' => $anotherUser->id,
            'game_system_id' => $system->id,
            'name' => 'Agente de outra pessoa',
            'resource_mode' => 'pe_sanidade',
            'progression_mode' => 'nex_patente',
            'nex' => 5,
        ]);

        $this->actingAs($owner)
            ->get(route('characters.index'))
            ->assertOk()
            ->assertSee('Agente da proprietária')
            ->assertDontSee('Agente de outra pessoa');
    }

    public function test_login_rejects_a_wrong_password_without_signing_in(): void
    {
        $user = User::factory()->create([
            'email' => 'jogador@example.test',
            'senha' => 'uma-senha-forte',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'senha-errada',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_the_loaded_catalog_matches_its_coverage_manifest(): void
    {
        $this->seed(GameCatalogSeeder::class);

        $manifest = json_decode(
            file_get_contents(database_path('seeders/data/op_catalog_manifest.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $sourceNames = [
            'OP_BASE' => 'Ordem Paranormal RPG — Livro de Regras',
            'OP_ARQUIVOS' => 'Arquivos Secretos',
            'OP_SOBREVIVENDO' => 'Sobrevivendo ao Horror',
        ];

        foreach ($manifest['sources'] as $code => $expectedTypes) {
            $source = RuleSource::where('name', $sourceNames[$code])->firstOrFail();
            foreach ($expectedTypes as $type => $expectedCount) {
                $this->assertSame(
                    $expectedCount,
                    CatalogEntry::where('rule_source_id', $source->id)
                        ->where('entry_type', $type)
                        ->count(),
                    "$code / $type",
                );
            }
        }

        $this->assertSame(
            array_sum(array_map('array_sum', $manifest['sources'])),
            CatalogEntry::count(),
        );
        $this->assertNotNull(GameSystem::where('code', 'T20')->first());
        $this->assertFalse(CatalogEntry::whereHas('gameSystem', fn ($query) => $query->where('code', 'T20'))->exists());
    }

    public function test_the_database_rejects_an_item_from_a_different_game_system(): void
    {
        $op = GameSystem::create(['code' => 'OP', 'name' => 'Ordem Paranormal']);
        $t20 = GameSystem::create(['code' => 'T20', 'name' => 'Tormenta20']);
        $user = User::factory()->create();
        $character = Character::create([
            'user_id' => $user->id,
            'game_system_id' => $op->id,
            'name' => 'Agente de teste',
            'nex' => 5,
        ]);
        $t20Item = CatalogEntry::create([
            'game_system_id' => $t20->id,
            'entry_type' => 'item',
            'name' => 'Item de T20',
            'search_name' => 'itemdet20',
            'is_homebrew' => false,
        ]);

        $this->expectException(QueryException::class);
        $character->items()->create([
            'entry_id' => $t20Item->id,
            'game_system_id' => $op->id,
            'quantity' => 1,
        ]);
    }

    public function test_the_database_rejects_powers_and_rituals_from_another_game_system(): void
    {
        [$op, $t20, $character] = $this->characterAndSystems();
        $power = $this->catalogEntry($t20, 'general_power', 'Poder de T20');
        $ritual = $this->catalogEntry($t20, 'ritual', 'Ritual de T20');

        try {
            $character->powers()->attach($power->id, ['game_system_id' => $op->id, 'selection_type' => 'general_power']);
            self::fail('O banco aceitou poder de outro sistema.');
        } catch (QueryException) {
            self::assertDatabaseCount('character_powers', 0);
        }

        $this->expectException(QueryException::class);
        $character->rituals()->attach($ritual->id, ['game_system_id' => $op->id]);
    }

    public function test_the_database_rejects_an_item_modification_from_another_game_system(): void
    {
        [$op, $t20, $character] = $this->characterAndSystems();
        $opItem = $this->catalogEntry($op, 'item', 'Arma de OP');
        $t20Modification = $this->catalogEntry($t20, 'item_modification', 'Modificação de T20');
        $item = $character->items()->create([
            'entry_id' => $opItem->id,
            'game_system_id' => $op->id,
            'quantity' => 1,
        ]);

        $this->expectException(QueryException::class);
        DB::table('character_item_modifications')->insert([
            'character_item_id' => $item->id,
            'entry_id' => $t20Modification->id,
            'game_system_id' => $op->id,
        ]);
    }

    public function test_the_server_rejects_all_cross_system_catalog_choices_on_an_op_character(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $op = GameSystem::where('code', 'OP')->firstOrFail();
        $t20 = GameSystem::where('code', 'T20')->firstOrFail();
        $user = User::factory()->create();
        $this->actingAs($user);
        $entry = fn (GameSystem $system, string $type, string $name) => CatalogEntry::where('game_system_id', $system->id)
            ->where('entry_type', $type)->where('name', $name)->firstOrFail();
        $t20Power = $this->catalogEntry($t20, 'general_power', 'Poder T20');
        $t20Ritual = $this->catalogEntry($t20, 'ritual', 'Ritual T20');
        $t20Item = $this->catalogEntry($t20, 'item', 'Item T20');
        $t20Modification = $this->catalogEntry($t20, 'item_modification', 'Modificação T20');

        $this->post(route('characters.store'), [
            'name' => 'Tentativa de mistura', 'resource_mode' => 'pd', 'progression_mode' => 'nex_only',
            'nex' => 5, 'strength' => 1, 'agility' => 1, 'intellect' => 1, 'vigor' => 1, 'presence' => 1,
            'enabled_source_ids' => RuleSource::where('game_system_id', $op->id)->pluck('id')->all(),
            'class_entry_id' => $entry($op, 'class', 'Combatente')->id,
            'trail_entry_id' => $entry($op, 'trail', 'Aniquilador')->id,
            'origin_entry_id' => $entry($op, 'origin', 'Acadêmico')->id,
            'survivor_stages' => 0,
            'power_ids' => [$t20Power->id],
            'ritual_ids' => [$t20Ritual->id],
            'item_ids' => [$t20Item->id],
            'item_modifications' => [$t20Item->id => [$t20Modification->id]],
        ])->assertSessionHasErrors('catalog');

        $this->assertDatabaseMissing('characters', ['name' => 'Tentativa de mistura']);
    }

    public function test_a_character_saves_and_reopens_its_supplemental_survivor_class_and_equipment(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);
        $op = GameSystem::where('code', 'OP')->firstOrFail();
        $sources = RuleSource::where('game_system_id', $op->id)->pluck('id')->all();
        $entry = fn (string $type, string $name) => CatalogEntry::where('game_system_id', $op->id)
            ->where('entry_type', $type)->where('name', $name)->firstOrFail();

        $payload = [
            'name' => 'Agente de exemplo',
            'resource_mode' => 'pe_sanidade',
            'progression_mode' => 'nex_only',
            'nex' => 15,
            'strength' => 1,
            'agility' => 1,
            'intellect' => 1,
            'vigor' => 1,
            'presence' => 1,
            'enabled_source_ids' => $sources,
            'class_entry_id' => $entry('class', 'Combatente')->id,
            'trail_entry_id' => $entry('trail', 'Aniquilador')->id,
            'survivor_stages' => 2,
            'survivor_trail_entry_id' => $entry('trail', 'Durão')->id,
            'origin_entry_id' => $entry('origin', 'Acadêmico')->id,
            'power_ids' => [$entry('class_power', 'Armamento Pesado')->id],
            'skill_ids' => [$entry('skill', 'Luta')->id],
            'ritual_ids' => [$entry('ritual', 'Amaldiçoar Arma')->id],
            'item_ids' => [$entry('item', 'Acha')->id, $entry('item', 'Fuzil de Assalto')->id],
            'item_modifications' => [
                $entry('item', 'Acha')->id => [$entry('item_modification', 'Alongada')->id],
                $entry('item', 'Fuzil de Assalto')->id => [$entry('item_modification', 'Carregador Rápido')->id],
            ],
        ];

        $invalidPowerPayload = $payload;
        $invalidPowerPayload['nex'] = 5;
        unset($invalidPowerPayload['trail_entry_id']);
        $this->post(route('characters.store'), $invalidPowerPayload)->assertSessionHasErrors('power_ids');
        $lockedTrail = $payload;
        $lockedTrail['survivor_stages'] = 1;
        $this->post(route('characters.store'), $lockedTrail)->assertSessionHasErrors('survivor_trail_entry_id');
        unset($lockedTrail['survivor_trail_entry_id']);
        $lockedTrail['name'] = 'Sobrevivente sem trilha';
        $this->post(route('characters.store'), $lockedTrail)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('character_classes', ['role' => 'supplemental', 'stage_count' => 1, 'trail_entry_id' => null]);
        $invalidGeneralPower = $payload;
        $invalidGeneralPower['power_ids'] = [$entry('general_power', 'Acrobático')->id];
        $invalidGeneralPower['agility'] = 0;
        $this->post(route('characters.store'), $invalidGeneralPower)->assertSessionHasErrors('power_ids');
        $invalidModificationPayload = $payload;
        $invalidModificationPayload['item_modifications'][$entry('item', 'Acha')->id] = [$entry('item_modification', 'Abascanta')->id];
        $this->post(route('characters.store'), $invalidModificationPayload)->assertSessionHasErrors('item_modifications');
        $this->assertDatabaseMissing('characters', ['name' => 'Agente de exemplo']);

        $response = $this->post(route('characters.store'), $payload);
        $response->assertSessionHasNoErrors();
        $character = Character::where('name', 'Agente de exemplo')->firstOrFail();
        $response->assertRedirect(route('characters.show', $character));
        $this->assertDatabaseHas('character_skills', [
            'character_id' => $character->id,
            'entry_id' => $entry('skill', 'Luta')->id,
            'training' => 'trained',
        ]);

        $this->assertDatabaseHas('character_classes', [
            'character_id' => $character->id,
            'role' => 'main',
            'class_entry_id' => $entry('class', 'Combatente')->id,
            'trail_entry_id' => $entry('trail', 'Aniquilador')->id,
        ]);
        $this->assertDatabaseHas('character_classes', [
            'character_id' => $character->id,
            'role' => 'supplemental',
            'class_entry_id' => $entry('class', 'Sobrevivente')->id,
            'trail_entry_id' => $entry('trail', 'Durão')->id,
            'stage_count' => 2,
        ]);
        $this->assertDatabaseHas('character_item_modifications', [
            'entry_id' => $entry('item_modification', 'Alongada')->id,
            'game_system_id' => $op->id,
        ]);
        $this->assertDatabaseHas('character_item_modifications', [
            'entry_id' => $entry('item_modification', 'Carregador Rápido')->id,
            'game_system_id' => $op->id,
        ]);

        $this->get(route('characters.show', $character))
            ->assertOk()->assertSee('Sobrevivente')->assertSee('Durão')->assertSee('Alongada');
        $this->get(route('characters.edit', $character))->assertOk()->assertSee('Agente de exemplo')->assertSee('Durão');

        $payload['survivor_stages'] = 5;
        $this->put(route('characters.update', $character), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('characters.show', $character));
        $this->assertDatabaseHas('character_classes', [
            'character_id' => $character->id,
            'role' => 'supplemental',
            'stage_count' => 5,
        ]);
    }

    public function test_homebrew_items_are_saved_for_and_shown_only_to_their_owner(): void
    {
        $this->seed(GameCatalogSeeder::class);
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

        $this->actingAs($owner)->post(route('homebrew-items.store'), [
            'name' => 'Lanterna da jogadora',
            'summary' => 'Uma lanterna caseira para teste.',
            'item_type' => 'general',
            'category' => 0,
            'spaces' => 1,
        ])->assertRedirect(route('characters.create'));

        $item = CatalogEntry::where('name', 'Lanterna da jogadora')->firstOrFail();
        $this->assertSame($owner->id, $item->owner_id);
        $this->assertTrue($item->is_homebrew);
        $this->actingAs($owner)->get(route('characters.create'))->assertSee('Lanterna da jogadora');

        $op = GameSystem::where('code', 'OP')->firstOrFail();
        $sourceIds = RuleSource::where('game_system_id', $op->id)->pluck('id')->all();
        $entry = fn (string $type, string $name) => CatalogEntry::where('game_system_id', $op->id)
            ->where('entry_type', $type)->where('name', $name)->firstOrFail();
        $characterData = [
            'name' => 'Ficha com item próprio', 'resource_mode' => 'pd', 'progression_mode' => 'nex_patente',
            'nex' => 5, 'rank' => 'Recruta', 'strength' => 1, 'agility' => 1, 'intellect' => 1,
            'vigor' => 1, 'presence' => 1, 'enabled_source_ids' => $sourceIds,
            'class_entry_id' => $entry('class', 'Combatente')->id,
            'origin_entry_id' => $entry('origin', 'Acadêmico')->id,
            'survivor_stages' => 0, 'item_ids' => [$item->id],
        ];
        $this->actingAs($owner)->post(route('characters.store'), $characterData)->assertSessionHasNoErrors();
        $character = Character::where('name', 'Ficha com item próprio')->firstOrFail();
        $this->assertDatabaseHas('character_items', [
            'character_id' => $character->id,
            'entry_id' => $item->id,
            'game_system_id' => $op->id,
        ]);

        $this->actingAs($anotherUser)->get(route('characters.create'))->assertDontSee('Lanterna da jogadora');
        $this->actingAs($anotherUser)->post(route('characters.store'), $characterData)->assertSessionHasErrors('catalog');
    }

    private function characterAndSystems(): array
    {
        $op = GameSystem::create(['code' => 'OP', 'name' => 'Ordem Paranormal']);
        $t20 = GameSystem::create(['code' => 'T20', 'name' => 'Tormenta20']);
        $user = User::factory()->create();
        $character = Character::create([
            'user_id' => $user->id,
            'game_system_id' => $op->id,
            'name' => 'Agente de teste',
            'nex' => 5,
        ]);

        return [$op, $t20, $character];
    }

    private function catalogEntry(GameSystem $system, string $type, string $name): CatalogEntry
    {
        return CatalogEntry::create([
            'game_system_id' => $system->id,
            'entry_type' => $type,
            'name' => $name,
            'search_name' => strtolower(str_replace(' ', '', $name)),
            'is_homebrew' => false,
        ]);
    }
}
