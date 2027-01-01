<?php

namespace App\Services;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use App\Models\RuleSource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrdemCharacterValidator
{
    public const NEX_VALUES = [5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55, 60, 65, 70, 75, 80, 85, 90, 95, 99];

    public function validate(Request $request): array
    {
        $request->validate(['system' => ['sometimes', 'string', Rule::in(['OP'])]]);
        $op = GameSystem::forCode('OP');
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
