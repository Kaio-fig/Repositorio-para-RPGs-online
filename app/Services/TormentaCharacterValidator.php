<?php

namespace App\Services;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TormentaCharacterValidator
{
    public const ATTRIBUTES = ['strength', 'dexterity', 'constitution', 'intelligence', 'wisdom', 'charisma'];

    public function validate(Request $request): array
    {
        $rules = [
            'system' => ['required', 'in:T20'],
            'name' => ['required', 'string', 'max:100'],
            'level' => ['required', 'integer', 'between:1,20'],
            'race_entry_id' => ['required', 'integer'],
            'class_entry_id' => ['required', 'integer'],
            'origin_entry_id' => ['required', 'integer'],
            'casting_path' => ['nullable', 'in:mago,divina'],
            'deity' => ['nullable', 'string', 'max:60'],
            'attribute_increase' => ['nullable', 'in:'.implode(',', self::ATTRIBUTES)],
            'item_modifications' => ['nullable', 'array', 'max:60'],
            'item_modifications.*' => ['array', 'max:7'],
            'item_modifications.*.*' => ['integer'],
            'item_modification_choices' => ['nullable', 'array', 'max:60'],
            'item_modification_choices.*' => ['array', 'max:7'],
            'item_modification_choices.*.*' => ['nullable', 'string', 'max:80'],
            'attributes' => ['required', 'array:'.implode(',', self::ATTRIBUTES)],
        ];
        foreach (self::ATTRIBUTES as $attribute) {
            $rules["attributes.$attribute"] = ['required', 'integer', 'between:-1,4'];
        }
        $groups = ['human_bonus', 'class_skill_ids', 'bonus_skill_ids', 'race_benefit_ids', 'origin_benefit_ids', 'power_ids', 'granted_power_ids', 'spell_ids', 'memorized_spell_ids', 'item_ids'];
        foreach ($groups as $group) {
            $rules[$group] = ['nullable', 'array', 'max:60'];
            $rules["$group.*"] = $group === 'human_bonus'
                ? ['string', 'distinct', 'in:'.implode(',', self::ATTRIBUTES)]
                : ['integer', 'distinct'];
        }
        $data = Validator::make($request->all(), $rules)->validate();
        foreach ($groups as $group) {
            $data[$group] = $data[$group] ?? [];
        }
        $data['level'] = (int) $data['level'];
        $system = GameSystem::forCode('T20');
        $ids = collect([$data['race_entry_id'], $data['class_entry_id'], $data['origin_entry_id']]);
        foreach (array_slice($groups, 1) as $group) {
            $ids = $ids->merge($data[$group]);
        }
        $ids = $ids->merge(collect($data['item_modifications'] ?? [])->flatten());
        $ids = $ids->map(fn ($id) => (int) $id)->unique()->values();
        $entries = CatalogEntry::where('game_system_id', $system->id)->whereIn('id', $ids)
            ->where(function ($query) {
                $query->whereNull('owner_id')->orWhere('owner_id', auth()->id());
            })->get()->keyBy('id');
        $fail = function (string $field, string $message): never {
            throw ValidationException::withMessages([$field => $message]);
        };
        if ($entries->count() !== $ids->count()) {
            $fail('system', 'Uma opção não pertence ao catálogo de Tormenta20 ou não está disponível.');
        }
        $entry = function ($id, array $types, string $field) use ($entries, $fail) {
            $result = $entries->get((int) $id);
            if (!$result || !in_array($result->entry_type, $types, true)) {
                $fail($field, 'Escolha uma opção válida para este campo.');
            }
            return $result;
        };
        $race = $entry($data['race_entry_id'], ['race'], 'race_entry_id');
        $class = $entry($data['class_entry_id'], ['class'], 'class_entry_id');
        $origin = $entry($data['origin_entry_id'], ['origin'], 'origin_entry_id');
        $raceRules = $race->mechanics ?? [];
        $classRules = $class->mechanics ?? [];
        if (!empty($classRules['reference_only'])) {
            $fail('class_entry_id', 'Esta variante está catalogada para consulta e ainda não possui ficha automatizada.');
        }
        $attributes = array_map('intval', $data['attributes']);
        $costs = [-1 => -1, 0 => 0, 1 => 1, 2 => 2, 3 => 4, 4 => 7];
        if (array_sum(array_map(fn ($value) => $costs[$value], $attributes)) > 10) {
            $fail('attributes', 'A distribuição de atributos ultrapassa os 10 pontos disponíveis.');
        }
        if (count($data['human_bonus']) !== ($raceRules['flexible_bonuses'] ?? 0)) {
            $fail('human_bonus', 'Distribua os bônus de atributo exigidos pela raça.');
        }
        foreach (($raceRules['bonuses'] ?? []) as $key => $bonus) {
            $attributes[$key] += $bonus;
        }
        foreach ($data['human_bonus'] as $key) {
            $attributes[$key]++;
        }
        $select = fn ($key, $types) => collect($data[$key])->map(fn ($id) => $entry($id, $types, $key));
        $classSkills = $select('class_skill_ids', ['skill']);
        $bonusSkills = $select('bonus_skill_ids', ['skill']);
        $raceBenefits = $select('race_benefit_ids', ['skill', 'general_power']);
        $originBenefits = $select('origin_benefit_ids', ['skill', 'general_power']);
        $powers = $select('power_ids', ['general_power', 'class_power', 'tormenta_power']);
        $granted = $select('granted_power_ids', ['granted_power']);
        if ($powers->contains(fn ($p) => !empty($p->mechanics['origin_only']))
            || $raceBenefits->contains(fn ($p) => !empty($p->mechanics['origin_only']))) {
            $fail('power_ids', 'Este poder só pode ser escolhido como benefício da origem.');
        }
        $spells = $select('spell_ids', ['spell']);
        $memorized = $select('memorized_spell_ids', ['spell']);
        $items = $select('item_ids', ['item']);
        if ($items->contains(fn ($item) => !empty($item->mechanics['reference_only']))) {
            $fail('item_ids', 'Um item escolhido está disponível apenas para consulta.');
        }
        $itemModifications = [];
        foreach (($data['item_modifications'] ?? []) as $itemId => $modIds) {
            $item = $items->firstWhere('id', (int) $itemId);
            if (!$item) $fail('item_modifications', 'Escolha o item antes de modificá-lo.');
            $mods = collect($modIds)->map(fn ($id) => $entry($id, ['item_modification'], 'item_modifications'));
            if ($problem = TormentaEquipmentRules::problem($item, $mods)) $fail('item_modifications', $problem);
            foreach ($mods as $mod) {
                if (!empty($mod->requirements['choice_label'])
                    && trim($data['item_modification_choices'][$itemId][$mod->id] ?? '') === '') {
                    $fail('item_modification_choices', 'Informe a escolha associada a '.$mod->name.'.');
                }
                if ($type = ($mod->requirements['choice_type'] ?? null)) {
                    $choice = $data['item_modification_choices'][$itemId][$mod->id] ?? '';
                    $valid = CatalogEntry::where('game_system_id', $system->id)->where('entry_type', $type)
                        ->where(fn ($q) => $q->whereNull('owner_id')->orWhere('owner_id', auth()->id()))
                        ->whereKey($choice)->exists();
                    if (!$valid) $fail('item_modification_choices', 'A escolha associada a '.$mod->name.' não existe no catálogo.');
                }
            }
            $itemModifications[(int) $itemId] = $mods;
        }

        $increase = $raceBenefits->concat($originBenefits)->concat($powers)->concat($granted)
            ->contains(fn ($p) => ($p->requirements['choice'] ?? null) === 'attribute');
        if ($increase !== !empty($data['attribute_increase'])) {
            $fail('attribute_increase', 'Escolha um atributo apenas quando tiver Aumento de Atributo.');
        }
        if ($increase) $attributes[$data['attribute_increase']]++;
        $classNames = $classSkills->pluck('name')->all();
        $skillGroups = $classRules['skill_groups'] ?? [];
        $pool = $classRules['skill_pool'] ?? [];
        if (count($classNames) !== count($skillGroups) + ($classRules['skill_count'] ?? 0)) {
            $fail('class_skill_ids', 'Selecione a quantidade de perícias da classe.');
        }
        $remaining = $classNames;
        foreach ($skillGroups as $group) {
            $matches = array_values(array_intersect($remaining, $group));
            if (count($matches) < 1) {
                $fail('class_skill_ids', 'Escolha uma perícia de cada grupo obrigatório da classe.');
            }
            $chosen = $matches[0];
            unset($remaining[array_search($chosen, $remaining, true)]);
            $remaining = array_values($remaining);
        }
        if (count(array_diff($remaining, $pool))) {
            $fail('class_skill_ids', 'Uma perícia não está disponível para esta classe.');
        }
        if ($bonusSkills->count() !== max(0, $attributes['intelligence'])) {
            $fail('bonus_skill_ids', 'As perícias adicionais devem corresponder à Inteligência.');
        }
        if ($raceBenefits->count() !== ($raceRules['benefits'] ?? 0)
            || $raceBenefits->where('entry_type', 'general_power')->count() > ($raceRules['max_power_benefits'] ?? 0)) {
            $fail('race_benefit_ids', 'Selecione os benefícios permitidos pela raça.');
        }
        if ($originBenefits->count() !== 2 || count(array_diff($originBenefits->pluck('name')->all(), $origin->mechanics['benefits'] ?? []))) {
            $fail('origin_benefit_ids', 'Escolha dois benefícios disponíveis na origem.');
        }
        $allBenefits = $classSkills->concat($bonusSkills)->concat($raceBenefits)->concat($originBenefits)->concat($powers)->concat($granted);
        if ($allBenefits->pluck('id')->unique()->count() !== $allBenefits->count()) {
            $fail('power_ids', 'A mesma perícia ou poder foi escolhido mais de uma vez.');
        }
        if ($powers->count() !== $data['level'] - 1) {
            $fail('power_ids', 'Escolha um poder por nível após o primeiro.');
        }
        $deity = $data['deity'] ?? null;
        if ($deity && !in_array($deity, TormentaPowerRules::deitiesFor($race->name, $class->name), true)) {
            $fail('deity', 'A divindade não está disponível para esta raça e classe.');
        }
        if ($class->name === 'Clérigo' && !$deity) $fail('deity', 'O clérigo precisa de uma divindade.');
        $grantedCount = $deity ? ($class->name === 'Clérigo' ? 2 : 1) : 0;
        if ($granted->count() !== $grantedCount) {
            $fail('granted_power_ids', 'Escolha um poder concedido se houver uma divindade.');
        }
        $allPowers = $allBenefits->whereIn('entry_type', ['general_power', 'class_power', 'tormenta_power', 'granted_power']);
        $powerNames = $allPowers->map(fn ($p) => $p->mechanics['base_name'] ?? $p->name)->all();
        $context = [
            'attributes' => $attributes, 'class' => $class->name, 'race' => $race->name, 'level' => $data['level'],
            'skills' => $allBenefits->where('entry_type', 'skill')->pluck('name')->all(),
            'powers' => $powerNames, 'path' => $data['casting_path'] ?? null,
            'deity' => $deity, 'circle' => ($classRules['casting'] ?? null) ? min(5, 1 + intdiv($data['level'] - 1, 4)) : 0,
            'spells' => $spells->pluck('name')->all(),
            'proficiencies' => in_array($class->name, ['Guerreiro', 'Clérigo'], true) ? ['armaduras pesadas', 'escudos', ...($class->name === 'Guerreiro' ? ['armas marciais'] : [])] : [],
            'tormenta_count' => $allPowers->where('entry_type', 'tormenta_power')->count(),
        ];
        foreach ($allPowers as $power) {
            $individual = $context;
            $name = $power->mechanics['base_name'] ?? $power->name;
            $individual['powers'] = array_values(array_diff($powerNames, [$name]));
            if ($power->entry_type === 'tormenta_power') $individual['tormenta_count']--;
            if (!TormentaPowerRules::eligible($power, $individual)) {
                $fail('power_ids', 'Pré-requisito não atendido ou escolha adicional ainda não disponível para '.$power->name.'.');
            }
        }
        $casting = $classRules['casting'] ?? null;
        if (($data['casting_path'] ?? null) !== $casting) {
            $fail('casting_path', 'O caminho de conjuração não corresponde à classe.');
        }
        if ($casting === 'mago') {
            $maxCircle = min(5, 1 + intdiv($data['level'] - 1, 4));
            $known = 4 + $data['level'] - 1 + intdiv($data['level'] - 1, 4);
            if ($spells->count() !== $known || $memorized->count() !== intdiv($known, 2)
                || $memorized->pluck('id')->diff($spells->pluck('id'))->isNotEmpty()) {
                $fail('spell_ids', 'Confira a quantidade de magias conhecidas e memorizadas do Mago.');
            }
            foreach ($spells as $spell) {
                if (!in_array($spell->mechanics['tradition'] ?? '', ['arcane', 'universal'], true) || ($spell->mechanics['circle'] ?? 99) > $maxCircle) {
                    $fail('spell_ids', 'Uma magia excede o círculo permitido.');
                }
            }
            for ($circle = 2; $circle <= $maxCircle; $circle++) {
                if ($spells->filter(fn ($spell) => ($spell->mechanics['circle'] ?? 0) === $circle)->count() < 1) {
                    $fail('spell_ids', 'Escolha ao menos uma magia de cada novo círculo desbloqueado.');
                }
            }
        } elseif ($casting === 'divina') {
            $maxCircle = min(5, 1 + intdiv($data['level'] - 1, 4));
            if ($spells->count() !== 3 + $data['level'] - 1 || $memorized->isNotEmpty()) {
                $fail('spell_ids', 'Confira a quantidade de magias divinas conhecidas.');
            }
            foreach ($spells as $spell) {
                if (!in_array($spell->mechanics['tradition'] ?? '', ['divine', 'universal'], true)
                    || ($spell->mechanics['circle'] ?? 99) > $maxCircle) {
                    $fail('spell_ids', 'Escolha magias divinas de círculos permitidos.');
                }
            }
        } elseif ($spells->isNotEmpty() || $memorized->isNotEmpty()) {
            $fail('spell_ids', 'Esta classe não conjura magias.');
        }
        return compact('data', 'system', 'race', 'class', 'origin', 'attributes', 'allBenefits', 'spells', 'items', 'itemModifications');
    }
}
