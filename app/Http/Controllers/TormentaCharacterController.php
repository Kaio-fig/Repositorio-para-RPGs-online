<?php

namespace App\Http\Controllers;

use App\Models\CatalogEntry;
use App\Models\Character;
use App\Models\GameSystem;
use App\Services\TormentaCharacterValidator;
use App\Services\TormentaResourceCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TormentaCharacterController extends Controller
{
    public function create()
    {
        return $this->form();
    }

    public function edit(int $characterId)
    {
        $character = auth()->user()->characters()->with(['tormentaDetails', 'classProgressions', 'powers', 'skills', 'spells', 'items.modifications'])->findOrFail($characterId);
        return $this->form($character);
    }

    private function form(?Character $character = null)
    {
        $system = GameSystem::forCode('T20');
        $systems = GameSystem::whereIn('code', GameSystem::CODES)->orderBy('code')->get();
        $entries = CatalogEntry::with('source')->where('game_system_id', $system->id)
            ->where(fn ($query) => $query->whereNull('owner_id')->orWhere('owner_id', auth()->id()))
            ->orderBy('name')->get();
        $details = $character?->tormentaDetails;
        $choices = $details?->choices ?? [];
        $selected = $choices + [
            'race_entry_id' => $details?->race_entry_id,
            'class_entry_id' => $character?->classProgressions->firstWhere('role', 'main')?->class_entry_id,
            'origin_entry_id' => $character?->origin_entry_id,
            'level' => $details?->level ?? 1,
            'attributes' => $details?->attributes ?? array_fill_keys(TormentaCharacterValidator::ATTRIBUTES, 0),
            'casting_path' => $details?->casting_path,
        ];
        return view('characters.tormenta-form', compact('character', 'system', 'systems', 'entries', 'selected'));
    }

    public function store(Request $request, TormentaCharacterValidator $validator, TormentaResourceCalculator $calculator)
    {
        return $this->save($request, $validator, $calculator);
    }

    public function update(Request $request, int $characterId, TormentaCharacterValidator $validator, TormentaResourceCalculator $calculator)
    {
        $character = auth()->user()->characters()->findOrFail($characterId);
        return $this->save($request, $validator, $calculator, $character);
    }

    private function save(Request $request, TormentaCharacterValidator $validator, TormentaResourceCalculator $calculator, ?Character $character = null)
    {
        $result = $validator->validate($request);
        extract($result, EXTR_SKIP);
        $maxima = $calculator->calculate($class->mechanics, $race->mechanics, $attributes, $data['level'],
            $allBenefits->whereIn('entry_type', ['general_power', 'class_power', 'tormenta_power', 'granted_power'])->map(fn ($p) => $p->mechanics)->all());
        $choices = [];
        foreach (['human_bonus', 'class_skill_ids', 'bonus_skill_ids', 'race_benefit_ids', 'origin_benefit_ids', 'power_ids', 'granted_power_ids', 'spell_ids', 'memorized_spell_ids', 'item_ids'] as $key) {
            $choices[$key] = $data[$key];
        }
        $choices['item_modifications'] = $data['item_modifications'] ?? [];
        $choices['item_modification_choices'] = $data['item_modification_choices'] ?? [];
        $choices['deity'] = $data['deity'] ?? null;
        $choices['attribute_increase'] = $data['attribute_increase'] ?? null;
        $character = DB::transaction(function () use ($character, $data, $system, $race, $class, $origin, $allBenefits, $spells, $items, $itemModifications, $maxima, $choices) {
            $values = [
                'game_system_id' => $system->id, 'name' => $data['name'],
                'resource_mode' => 'pv_pm', 'progression_mode' => 'level', 'nex' => null, 'rank' => null,
                'origin_entry_id' => $origin->id,
                'current_hp' => min($character?->current_hp ?? $maxima['hp'], $maxima['hp']),
                'current_pe' => null, 'current_sanity' => null, 'current_pd' => null,
            ];
            if ($character) {
                $character->update($values);
            } else {
                $character = auth()->user()->characters()->create($values);
            }
            $mana = min($character->tormentaDetails?->current_mana ?? $maxima['mana'], $maxima['mana']);
            $character->tormentaDetails()->updateOrCreate([], [
                'game_system_id' => $system->id, 'race_entry_id' => $race->id, 'level' => $data['level'],
                'attributes' => $data['attributes'], 'choices' => $choices,
                'casting_path' => $data['casting_path'] ?? null, 'current_mana' => $mana,
            ]);
            DB::table('character_classes')->updateOrInsert(['character_id' => $character->id, 'role' => 'main'], [
                'game_system_id' => $system->id, 'class_entry_id' => $class->id, 'trail_entry_id' => null, 'stage_count' => null,
            ]);
            $character->ruleSources()->syncWithPivotValues([$race->rule_source_id], ['game_system_id' => $system->id]);
            $powers = $allBenefits->whereIn('entry_type', ['general_power', 'class_power', 'tormenta_power', 'granted_power']);
            $skills = $allBenefits->where('entry_type', 'skill');
            $character->powers()->sync($powers->mapWithKeys(fn ($p) => [$p->id => ['game_system_id' => $system->id, 'selection_type' => $p->entry_type]])->all());
            $character->skills()->syncWithPivotValues($skills->pluck('id')->all(), ['game_system_id' => $system->id, 'training' => 'trained']);
            $character->spells()->syncWithPivotValues($spells->pluck('id')->all(), ['game_system_id' => $system->id]);
            $character->items()->delete();
            foreach ($items as $item) {
                $saved = $character->items()->create(['entry_id' => $item->id, 'game_system_id' => $system->id, 'quantity' => 1]);
                $saved->modifications()->syncWithPivotValues(
                    ($itemModifications[$item->id] ?? collect())->pluck('id')->all(), ['game_system_id' => $system->id]
                );
            }
            return $character;
        });
        return redirect()->route('characters.show', $character)->with('status', 'Ficha de Tormenta20 salva.');
    }

    public function show(int $characterId, TormentaResourceCalculator $calculator)
    {
        $character = auth()->user()->characters()->with(['tormentaDetails.race', 'classProgressions.classEntry', 'origin', 'powers', 'skills', 'spells', 'items.entry', 'items.modifications', 'gameSystem'])->findOrFail($characterId);
        $details = $character->tormentaDetails;
        $class = $character->classProgressions->firstWhere('role', 'main')->classEntry;
        $attributes = $details->attributes;
        foreach (($details->race->mechanics['bonuses'] ?? []) as $key => $bonus) {
            $attributes[$key] += $bonus;
        }
        foreach (($details->choices['human_bonus'] ?? []) as $key) {
            $attributes[$key]++;
        }
        if (!empty($details->choices['attribute_increase'])) $attributes[$details->choices['attribute_increase']]++;
        $maxima = $calculator->calculate($class->mechanics, $details->race->mechanics, $attributes, $details->level,
            $character->powers->map(fn ($p) => $p->mechanics)->all());
        $trainingBonus = $calculator->trainingBonus($details->level);
        $referenceIds = collect($details->choices['item_modification_choices'] ?? [])->flatten()
            ->filter(fn ($value) => is_numeric($value))->map(fn ($value) => (int) $value);
        $referenceNames = CatalogEntry::where('game_system_id', $character->game_system_id)
            ->whereIn('id', $referenceIds)->where(fn ($q) => $q->whereNull('owner_id')->orWhere('owner_id', auth()->id()))
            ->pluck('name', 'id');
        return view('characters.tormenta-show', compact('character', 'details', 'class', 'attributes', 'maxima', 'trainingBonus', 'referenceNames'));
    }
}
