<?php

namespace App\Http\Controllers;

use App\Models\CatalogEntry;
use App\Models\Character;
use App\Models\GameSystem;
use App\Models\RuleSource;
use App\Services\CharacterResourceCalculator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CharacterController extends Controller
{
    private const NEX_VALUES = [5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65, 70, 75, 80, 85, 90, 95, 99];

    public function index(): View
    {
        return view('characters.index', [
            'characters' => auth()->user()->characters()->with(['gameSystem', 'classProgressions.classEntry', 'classProgressions.trailEntry'])->latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('characters.form', $this->formData());
    }

    public function store(Request $request, CharacterResourceCalculator $calculator): RedirectResponse
    {
        [$data, $op, $entries, $sources, $mainClass, $mainTrail, $origin, $powers, $rituals, $items, $itemModifications, $survivorTrail] =
            $this->validatedCharacter($request);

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

    public function show(int $characterId, CharacterResourceCalculator $calculator): View
    {
        $character = auth()->user()->characters()->with([
            'gameSystem', 'origin.source', 'classProgressions.classEntry.source',
            'classProgressions.trailEntry.source', 'powers.source', 'rituals.source', 'items.entry.source',
        ])->findOrFail($characterId);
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

        return view('characters.form', $this->formData($character));
    }

    public function update(Request $request, int $characterId, CharacterResourceCalculator $calculator): RedirectResponse
    {
        $character = auth()->user()->characters()->with('classProgressions')->findOrFail($characterId);
        [$data, $op, $entries, $sources, $mainClass, $mainTrail, $origin, $powers, $rituals, $items, $itemModifications, $survivorTrail] =
            $this->validatedCharacter($request);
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
            'nexValues' => self::NEX_VALUES,
        ];
    }

    private function validatedCharacter(Request $request): array
    {
        $op = GameSystem::where('code', 'OP')->firstOrFail();
        $validSources = RuleSource::where('game_system_id', $op->id)->pluck('id')->all();
        $validNex = [...self::NEX_VALUES];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'resource_mode' => ['required', Rule::in(['pe_sanidade', 'pd'])],
            'progression_mode' => ['required', Rule::in(['nex_patente', 'nex_only'])],
            'nex' => ['required', 'integer', Rule::in($validNex)],
            'rank' => ['nullable', 'string', 'max:50'],
            'strength' => ['required', 'integer', 'between:0,5'],
            'agility' => ['required', 'integer', 'between:0,5'],
            'intellect' => ['required', 'integer', 'between:0,5'],
            'vigor' => ['required', 'integer', 'between:0,5'],
            'presence' => ['required', 'integer', 'between:0,5'],
            'enabled_source_ids' => ['required', 'array', 'min:1'],
            'enabled_source_ids.*' => ['required', 'integer', Rule::in($validSources)],
            'class_entry_id' => ['required', 'integer'],
            'trail_entry_id' => ['nullable', 'integer', Rule::requiredIf((int) $request->input('nex') >= 10)],
            'origin_entry_id' => ['required', 'integer'],
            'survivor_stages' => ['required', 'integer', 'between:0,5'],
            'survivor_trail_entry_id' => ['nullable', 'integer', Rule::requiredIf((int) $request->input('survivor_stages') >= 2)],
            'power_ids' => ['nullable', 'array'],
            'power_ids.*' => ['integer'],
            'ritual_ids' => ['nullable', 'array'],
            'ritual_ids.*' => ['integer'],
            'skill_ids' => ['nullable', 'array'],
            'skill_ids.*' => ['integer'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer'],
            'item_modifications' => ['nullable', 'array'],
            'item_modifications.*' => ['array'],
            'item_modifications.*.*' => ['integer'],
        ]);

        $sourceIds = array_values(array_unique(array_map('intval', $data['enabled_source_ids'])));
        $core = RuleSource::where('game_system_id', $op->id)->where('is_core', true)->firstOrFail();
        if (! in_array($core->id, $sourceIds, true)) {
            throw ValidationException::withMessages(['enabled_source_ids' => 'O livro-base precisa permanecer habilitado.']);
        }
        $data['enabled_source_ids'] = $sourceIds;

        $ids = array_values(array_unique(array_filter(array_merge(
            [$data['class_entry_id'], $data['trail_entry_id'] ?? null, $data['origin_entry_id']],
            [$data['survivor_trail_entry_id'] ?? null],
            $data['power_ids'] ?? [],
            $data['ritual_ids'] ?? [],
            $data['skill_ids'] ?? [],
            $data['item_ids'] ?? [],
            ...array_values($data['item_modifications'] ?? []),
        ))));
        $entries = CatalogEntry::with('source')->whereIn('id', $ids)
            ->where('game_system_id', $op->id)
            ->where(function ($query) use ($sourceIds) {
                $query->whereIn('rule_source_id', $sourceIds)
                    ->orWhere(function ($homebrew) {
                        $homebrew->where('owner_id', auth()->id())
                            ->where('is_homebrew', true)
                            ->where('entry_type', 'item');
                    });
            })
            ->where(function ($query) {
                $query->whereNull('owner_id')->orWhere('owner_id', auth()->id());
            })->get()->keyBy('id');
        if ($entries->count() !== count($ids)) {
            throw ValidationException::withMessages(['catalog' => 'Uma das opções não pertence ao sistema ou às fontes habilitadas.']);
        }

        $mainClass = $entries->get((int) $data['class_entry_id']);
        $mainTrail = $entries->get((int) ($data['trail_entry_id'] ?? 0));
        $origin = $entries->get((int) $data['origin_entry_id']);
        $this->assertEntryType($mainClass, ['class'], 'class_entry_id');
        if ((int) $data['nex'] < 10 && $mainTrail) {
            throw ValidationException::withMessages(['trail_entry_id' => 'A trilha principal é escolhida a partir de NEX 10%.']);
        }
        if ($mainTrail) {
            $this->assertEntryType($mainTrail, ['trail'], 'trail_entry_id');
        }
        $this->assertEntryType($origin, ['origin'], 'origin_entry_id');
        if ($mainClass->name === 'Sobrevivente') {
            throw ValidationException::withMessages(['class_entry_id' => 'Sobrevivente só pode ser usado como classe suplementar nesta ficha.']);
        }
        if ($mainTrail) {
            $this->assertTrailForClass($mainTrail, $mainClass, 'trail_entry_id');
        }

        $stages = (int) $data['survivor_stages'];
        $survivorTrail = $entries->get((int) ($data['survivor_trail_entry_id'] ?? 0));
        if ($stages < 2 && $survivorTrail) {
            throw ValidationException::withMessages(['survivor_trail_entry_id' => 'A trilha de Sobrevivente é escolhida a partir do estágio 2.']);
        }
        if ($stages > 0) {
            $survivorClass = CatalogEntry::where('game_system_id', $op->id)
                ->where('entry_type', 'class')->where('name', 'Sobrevivente')->first();
            if (! $survivorClass || ! in_array((int) $survivorClass->rule_source_id, $sourceIds, true)) {
                throw ValidationException::withMessages(['survivor_stages' => 'Habilite a fonte Sobrevivendo ao Horror para usar estágios de Sobrevivente.']);
            }
            if ($survivorTrail) {
                $this->assertEntryType($survivorTrail, ['trail'], 'survivor_trail_entry_id');
                $this->assertTrailForClass($survivorTrail, $survivorClass, 'survivor_trail_entry_id');
            }
        }

        $powers = $this->entriesOfType($entries, $data['power_ids'] ?? [], ['class_power', 'trail_power', 'general_power', 'paranormal_power', 'sacrifice_power'], 'power_ids');
        $rituals = $this->entriesOfType($entries, $data['ritual_ids'] ?? [], ['ritual'], 'ritual_ids');
        $skills = $this->entriesOfType($entries, $data['skill_ids'] ?? [], ['skill'], 'skill_ids');
        $items = $this->entriesOfType($entries, $data['item_ids'] ?? [], ['item'], 'item_ids');
        $modificationIds = array_merge([], ...array_values($data['item_modifications'] ?? []));
        $modifications = $this->entriesOfType($entries, $modificationIds, ['item_modification'], 'item_modifications');
        $itemModifications = [];
        foreach ($data['item_modifications'] ?? [] as $itemId => $idsForItem) {
            $itemId = (int) $itemId;
            $selectedItem = $items->firstWhere('id', $itemId);
            if (! $selectedItem) {
                throw ValidationException::withMessages(['item_modifications' => 'Escolha um item antes de adicionar modificações.']);
            }
            foreach (array_map('intval', $idsForItem) as $modificationId) {
                $modification = $modifications->firstWhere('id', $modificationId);
                if (! $modification || ! $this->isCompatibleModification($selectedItem, $modification)) {
                    throw ValidationException::withMessages(['item_modifications' => 'Uma modificação não é compatível com o item escolhido.']);
                }
                $itemModifications[$itemId][] = $modification;
            }
        }
        $trails = array_filter([$mainTrail, $survivorTrail]);
        foreach ($powers as $power) {
            $this->assertRequirements($power, $mainClass, $trails, (int) $data['nex'], $stages, $data, $powers, $skills);
        }
        foreach ($rituals as $ritual) {
            $this->assertRequirements($ritual, $mainClass, $trails, (int) $data['nex'], $stages, $data, $powers, $skills);
        }

        return [$data, $op, $entries, $sourceIds, $mainClass, $mainTrail, $origin, $powers, $rituals, $items, $itemModifications, $survivorTrail];
    }

    private function entriesOfType(Collection $entries, array $ids, array $allowedTypes, string $field): Collection
    {
        $selected = $entries->only(array_map('intval', $ids));
        foreach ($selected as $entry) {
            $this->assertEntryType($entry, $allowedTypes, $field);
        }

        return $selected;
    }

    private function assertEntryType(?CatalogEntry $entry, array $types, string $field): void
    {
        if (! $entry || ! in_array($entry->entry_type, $types, true)) {
            throw ValidationException::withMessages([$field => 'A opção escolhida não é compatível com este campo.']);
        }
    }

    private function assertTrailForClass(CatalogEntry $trail, CatalogEntry $class, string $field): void
    {
        $requiredClass = $trail->requirements['class'] ?? null;
        if ($requiredClass !== $class->name) {
            throw ValidationException::withMessages([$field => 'A trilha selecionada não pertence à classe escolhida.']);
        }
    }

    private function assertRequirements(CatalogEntry $entry, CatalogEntry $mainClass, array $trails, int $nex, int $stages, array $data, Collection $powers, Collection $skills): void
    {
        $requirements = $entry->requirements ?? [];
        if (isset($requirements['class']) && $requirements['class'] !== $mainClass->name && $requirements['class'] !== 'Sobrevivente') {
            throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige outra classe."]);
        }
        if (($requirements['class'] ?? null) === 'Sobrevivente' && $stages < 1) {
            throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige uma classe suplementar de Sobrevivente."]);
        }
        if (isset($requirements['trail']) && ! in_array($requirements['trail'], array_map(fn (CatalogEntry $trail) => $trail->name, $trails), true)) {
            throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige outra trilha."]);
        }
        if (isset($requirements['nex']) && (int) $requirements['nex'] > $nex) {
            throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige NEX maior."]);
        }
        $circle = (int) ($requirements['circle'] ?? $entry->mechanics['circle'] ?? 0);
        $circleMinimumNex = [1 => 5, 2 => 25, 3 => 55, 4 => 85];
        if ($circle > 0 && $nex < ($circleMinimumNex[$circle] ?? PHP_INT_MAX)) {
            throw ValidationException::withMessages(['ritual_ids' => "{$entry->name} exige NEX maior para este círculo."]);
        }
        if (isset($requirements['stage']) && (int) $requirements['stage'] > $stages) {
            throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige mais estágios de Sobrevivente."]);
        }
        $text = $requirements['text'] ?? '';
        $attributes = ['Agi' => 'agility', 'For' => 'strength', 'Int' => 'intellect', 'Vig' => 'vigor', 'Pre' => 'presence'];
        foreach (explode(';', $text) as $part) {
            preg_match_all('/\b(Agi|For|Int|Vig|Pre)\s*(\d+)\b/u', $part, $matches, PREG_SET_ORDER);
            if ($matches && ! collect($matches)->contains(fn ($match) => (int) $data[$attributes[$match[1]]] >= (int) $match[2])) {
                throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige um atributo maior."]);
            }
            if (preg_match('/NEX\s*(\d+)%/iu', $part, $match) && $nex < (int) $match[1]) {
                throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige NEX maior."]);
            }
            if (preg_match('/treinado em ([\p{L} ]+)/iu', $part, $match)) {
                if (! $skills->contains(fn ($skill) => mb_strtolower($skill->name) === mb_strtolower(trim($match[1])))) {
                    throw ValidationException::withMessages(['skill_ids' => "{$entry->name} exige treinamento em ".trim($match[1]).'.']);
                }
            }
            if (str_contains(mb_strtolower($part), 'treinado na perícia') && $skills->isEmpty()) {
                throw ValidationException::withMessages(['skill_ids' => "{$entry->name} exige uma perícia treinada."]);
            }
            $requiredPowers = array_filter(['Ataque Especial', 'Casca Grossa', 'Escolhido pelo Outro Lado', 'Poder do Flagelo'],
                fn ($name) => str_contains(mb_strtolower($part), mb_strtolower($name)));
            foreach ($requiredPowers as $name) {
                if (! $powers->contains(fn ($power) => $power->name === $name && $power->id !== $entry->id)) {
                    throw ValidationException::withMessages(['power_ids' => "{$entry->name} exige {$name}."]);
                }
            }
        }
    }

    private function isCompatibleModification(CatalogEntry $item, CatalogEntry $modification): bool
    {
        $required = mb_strtolower((string) ($modification->requirements['item_type'] ?? ''));
        $actual = mb_strtolower((string) ($item->mechanics['item_type'] ?? ''));

        return match ($required) {
            'arma' => $actual === 'weapon',
            'protecao' => $actual === 'protection',
            'acessorio' => $actual === 'general',
            'firearm, crossbow' => in_array($item->mechanics['weapon_family'] ?? '', ['firearm', 'crossbow'], true),
            default => false,
        };
    }
}
