<?php

namespace App\Http\Controllers;

use App\Models\CatalogEntry;
use App\Models\Character;
use App\Models\GameSystem;
use App\Models\RuleSource;
use App\Services\OrdemResourceCalculator;
use App\Services\OrdemCharacterValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CharacterController extends Controller
{
    public function index(): View
    {
        return view('characters.index', [
            'characters' => auth()->user()->characters()->with(['gameSystem', 'tormentaDetails', 'classProgressions.classEntry', 'classProgressions.trailEntry'])->latest()->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $system = GameSystem::forCode($request->query('system', 'OP'));
        $systems = GameSystem::whereIn('code', GameSystem::CODES)->orderBy('code')->get();

        if ($system->code === 'T20') {
            return app(TormentaCharacterController::class)->create();
        }

        return view('characters.form', $this->formData() + compact('system', 'systems'));
    }

    public function store(Request $request, OrdemResourceCalculator $calculator, OrdemCharacterValidator $validator): RedirectResponse
    {
        if ($request->input('system') === 'T20') {
            return app(TormentaCharacterController::class)->store($request, app(\App\Services\TormentaCharacterValidator::class), app(\App\Services\TormentaResourceCalculator::class));
        }
        [$data, $op, $entries, $sources, $mainClass, $mainTrail, $origin, $powers, $rituals, $items, $itemModifications, $survivorTrail] =
            $validator->validate($request);

        $maxima = $calculator->calculate(
            $mainClass->mechanics,
            $data['nex'],
            $data['vigor'],
            $data['presence'],
            $data['resource_mode'],
            $data['survivor_stages'],
        );

        $character = DB::transaction(function () use ($data, $op, $mainClass, $mainTrail, $origin, $powers, $rituals, $items, $itemModifications, $survivorTrail, $maxima) {
            $character = auth()->user()->characters()->create([
                'game_system_id' => $op->id,
                'name' => $data['name'],
                'resource_mode' => $data['resource_mode'],
                'progression_mode' => $data['progression_mode'],
                'nex' => $data['nex'],
                'rank' => $data['progression_mode'] === 'nex_patente' ? ($data['rank'] ?? null) : null,
                'origin_entry_id' => $origin->id,
                'strength' => $data['strength'],
                'agility' => $data['agility'],
                'intellect' => $data['intellect'],
                'vigor' => $data['vigor'],
                'presence' => $data['presence'],
                'current_hp' => $maxima['hp'],
                'current_pe' => $maxima['pe'] ?? null,
                'current_sanity' => $maxima['sanity'] ?? null,
                'current_pd' => $maxima['pd'] ?? null,
            ]);

            $character->classProgressions()->create([
                'class_entry_id' => $mainClass->id,
                'trail_entry_id' => $mainTrail?->id,
                'game_system_id' => $op->id,
                'role' => 'main',
                'stage_count' => null,
            ]);

            if ($data['survivor_stages'] > 0) {
                $survivor = CatalogEntry::where('game_system_id', $op->id)
                    ->where('entry_type', 'class')->where('name', 'Sobrevivente')->firstOrFail();
                $character->classProgressions()->create([
                    'class_entry_id' => $survivor->id,
                    'trail_entry_id' => $survivorTrail?->id,
                    'game_system_id' => $op->id,
                    'role' => 'supplemental',
                    'stage_count' => $data['survivor_stages'],
                ]);
            }

            $sourceIds = $data['enabled_source_ids'];
            $character->ruleSources()->syncWithPivotValues($sourceIds, ['game_system_id' => $op->id]);
            $character->powers()->sync($powers->mapWithKeys(fn (CatalogEntry $entry) => [
                $entry->id => ['game_system_id' => $op->id, 'selection_type' => $entry->entry_type],
            ])->all());
            $character->rituals()->syncWithPivotValues($rituals->modelKeys(), ['game_system_id' => $op->id]);
            $character->skills()->syncWithPivotValues($data['skill_ids'] ?? [], ['game_system_id' => $op->id, 'training' => 'trained']);

            foreach ($items as $entry) {
                $item = $character->items()->create([
                    'entry_id' => $entry->id,
                    'game_system_id' => $op->id,
                    'quantity' => 1,
                ]);
                $modificationsForItem = $itemModifications[$entry->id] ?? [];
                foreach ($modificationsForItem as $modification) {
                    DB::table('character_item_modifications')->insert([
                        'character_item_id' => $item->id,
                        'entry_id' => $modification->id,
                        'game_system_id' => $op->id,
                    ]);
                }
            }

            return $character;
        });

        return redirect()->route('characters.show', $character)->with('status', 'Personagem criado e recursos calculados.');
    }

    public function show(int $characterId, OrdemResourceCalculator $calculator): View
    {
        $character = auth()->user()->characters()->with([
            'gameSystem', 'origin.source', 'classProgressions.classEntry.source',
            'classProgressions.trailEntry.source', 'powers.source', 'rituals.source', 'items.entry.source',
        ])->findOrFail($characterId);
        if ($character->gameSystem?->code === 'T20') {
            return app(TormentaCharacterController::class)->show($characterId, app(\App\Services\TormentaResourceCalculator::class));
        }
        $mainClass = $character->classProgressions->firstWhere('role', 'main')?->classEntry;
        $stages = (int) ($character->classProgressions->firstWhere('role', 'supplemental')?->stage_count ?? 0);
        $maxima = $mainClass
            ? $calculator->calculate($mainClass->mechanics, $character->nex, $character->vigor, $character->presence, $character->resource_mode, $stages)
            : [];

        return view('characters.show', compact('character', 'maxima', 'stages'));
    }

    public function edit(int $characterId): View
    {
        $character = auth()->user()->characters()->with([
            'ruleSources', 'origin', 'classProgressions.classEntry', 'classProgressions.trailEntry',
            'powers', 'rituals', 'skills', 'items.entry',
        ])->findOrFail($characterId);

        $system = $character->gameSystem;
        if ($system?->code === 'T20') {
            return app(TormentaCharacterController::class)->edit($characterId);
        }
        abort_unless($system?->code === 'OP', 404);

        return view('characters.form', $this->formData($character) + [
            'system' => $system,
            'systems' => GameSystem::whereIn('code', GameSystem::CODES)->orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, int $characterId, OrdemResourceCalculator $calculator, OrdemCharacterValidator $validator): RedirectResponse
    {
        $character = auth()->user()->characters()->with(['classProgressions', 'gameSystem'])->findOrFail($characterId);
        if ($character->gameSystem?->code === 'T20') {
            return app(TormentaCharacterController::class)->update($request, $characterId, app(\App\Services\TormentaCharacterValidator::class), app(\App\Services\TormentaResourceCalculator::class));
        }
        abort_unless($character->gameSystem?->code === 'OP', 404);
        [$data, $op, $entries, $sources, $mainClass, $mainTrail, $origin, $powers, $rituals, $items, $itemModifications, $survivorTrail] =
            $validator->validate($request);
        $maxima = $calculator->calculate(
            $mainClass->mechanics,
            $data['nex'],
            $data['vigor'],
            $data['presence'],
            $data['resource_mode'],
            $data['survivor_stages'],
        );

        DB::transaction(function () use ($character, $data, $op, $mainClass, $mainTrail, $origin, $powers, $rituals, $items, $itemModifications, $survivorTrail, $maxima) {
            $currentHp = min((int) ($character->current_hp ?? $maxima['hp']), $maxima['hp']);
            $currentPe = isset($maxima['pe']) ? min((int) ($character->current_pe ?? $maxima['pe']), $maxima['pe']) : null;
            $currentSanity = isset($maxima['sanity']) ? min((int) ($character->current_sanity ?? $maxima['sanity']), $maxima['sanity']) : null;
            $currentPd = isset($maxima['pd']) ? min((int) ($character->current_pd ?? $maxima['pd']), $maxima['pd']) : null;

            $character->update([
                'game_system_id' => $op->id,
                'name' => $data['name'],
                'resource_mode' => $data['resource_mode'],
                'progression_mode' => $data['progression_mode'],
                'nex' => $data['nex'],
                'rank' => $data['progression_mode'] === 'nex_patente' ? ($data['rank'] ?? null) : null,
                'origin_entry_id' => $origin->id,
                'strength' => $data['strength'],
                'agility' => $data['agility'],
                'intellect' => $data['intellect'],
                'vigor' => $data['vigor'],
                'presence' => $data['presence'],
                'current_hp' => $currentHp,
                'current_pe' => $currentPe,
                'current_sanity' => $currentSanity,
                'current_pd' => $currentPd,
            ]);

            DB::table('character_classes')->updateOrInsert(
                ['character_id' => $character->id, 'role' => 'main'],
                [
                    'class_entry_id' => $mainClass->id,
                    'trail_entry_id' => $mainTrail?->id,
                    'game_system_id' => $op->id,
                    'stage_count' => null,
                ],
            );

            if ($data['survivor_stages'] > 0) {
                $survivor = CatalogEntry::where('game_system_id', $op->id)
                    ->where('entry_type', 'class')->where('name', 'Sobrevivente')->firstOrFail();
                DB::table('character_classes')->updateOrInsert(
                    ['character_id' => $character->id, 'role' => 'supplemental'],
                    [
                        'class_entry_id' => $survivor->id,
                        'trail_entry_id' => $survivorTrail?->id,
                        'game_system_id' => $op->id,
                        'stage_count' => $data['survivor_stages'],
                    ],
                );
            } else {
                $character->classProgressions()->where('role', 'supplemental')->delete();
            }

            $character->ruleSources()->syncWithPivotValues($data['enabled_source_ids'], ['game_system_id' => $op->id]);
            $character->powers()->sync($powers->mapWithKeys(fn (CatalogEntry $entry) => [
                $entry->id => ['game_system_id' => $op->id, 'selection_type' => $entry->entry_type],
            ])->all());
            $character->rituals()->syncWithPivotValues($rituals->modelKeys(), ['game_system_id' => $op->id]);
            $character->skills()->syncWithPivotValues($data['skill_ids'] ?? [], ['game_system_id' => $op->id, 'training' => 'trained']);
            $character->items()->delete();
            foreach ($items as $entry) {
                $item = $character->items()->create(['entry_id' => $entry->id, 'game_system_id' => $op->id, 'quantity' => 1]);
                foreach ($itemModifications[$entry->id] ?? [] as $modification) {
                    DB::table('character_item_modifications')->insert([
                        'character_item_id' => $item->id,
                        'entry_id' => $modification->id,
                        'game_system_id' => $op->id,
                    ]);
                }
            }
        });

        return redirect()->route('characters.show', $character)->with('status', 'Personagem atualizado e recursos recalculados.');
    }

    public function destroy(int $characterId): RedirectResponse
    {
        auth()->user()->characters()->findOrFail($characterId)->delete();

        return redirect()->route('characters.index')->with('status', 'Personagem removido.');
    }

    private function formData(?Character $character = null): array
    {
        $op = GameSystem::where('code', 'OP')->firstOrFail();
        $entries = CatalogEntry::with('source')
            ->where('game_system_id', $op->id)
            ->where(function ($query) {
                $query->whereNull('owner_id')->orWhere('owner_id', auth()->id());
            })->orderBy('name')->get();
        $supplement = $character?->classProgressions->firstWhere('role', 'supplemental');
        $main = $character?->classProgressions->firstWhere('role', 'main');

        return [
            'character' => $character,
            'sources' => RuleSource::where('game_system_id', $op->id)->orderBy('is_core', 'desc')->orderBy('name')->get(),
            'mainClasses' => $entries->where('entry_type', 'class')->where('name', '!=', 'Sobrevivente')->values(),
            'survivor' => $entries->first(fn (CatalogEntry $entry) => $entry->entry_type === 'class' && $entry->name === 'Sobrevivente'),
            'origins' => $entries->where('entry_type', 'origin')->values(),
            'trails' => $entries->where('entry_type', 'trail')->values(),
            'powers' => $entries->whereIn('entry_type', ['class_power', 'trail_power', 'general_power', 'paranormal_power', 'sacrifice_power'])->values(),
            'rituals' => $entries->where('entry_type', 'ritual')->values(),
            'items' => $entries->where('entry_type', 'item')->values(),
            'modifications' => $entries->where('entry_type', 'item_modification')->values(),
            'skills' => $entries->where('entry_type', 'skill')->values(),
            'selectedSourceIds' => $character ? $character->ruleSources->modelKeys() : $entries->pluck('rule_source_id')->unique()->all(),
            'selectedPowerIds' => $character?->powers->modelKeys() ?? [],
            'selectedRitualIds' => $character?->rituals->modelKeys() ?? [],
            'selectedSkillIds' => $character?->skills->modelKeys() ?? [],
            'selectedItemIds' => $character?->items->pluck('entry_id')->all() ?? [],
            'selectedItemModifications' => $character?->items->mapWithKeys(fn ($item) => [$item->entry_id => $item->modifications->modelKeys()])->all() ?? [],
            'mainClassId' => $main?->class_entry_id,
            'mainTrailId' => $main?->trail_entry_id,
            'survivorStages' => (int) ($supplement?->stage_count ?? 0),
            'survivorTrailId' => $supplement?->trail_entry_id,
            'nexValues' => OrdemCharacterValidator::NEX_VALUES,
        ];
    }

}
