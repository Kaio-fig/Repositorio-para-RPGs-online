<?php

namespace App\Http\Controllers;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomebrewItemController extends Controller
{
    public function create(): View
    {
        return view('homebrew-items.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:1000'],
            'item_type' => ['required', Rule::in(['weapon', 'protection', 'general'])],
            'category' => ['required', 'integer', 'between:0,4'],
            'spaces' => ['required', 'integer', 'between:0,99'],
            'damage' => ['nullable', 'string', 'max:40', Rule::requiredIf($request->input('item_type') === 'weapon')],
            'critical' => ['nullable', 'string', 'max:20'],
            'range' => ['nullable', 'string', 'max:40'],
            'damage_type' => ['nullable', 'string', 'max:12'],
            'defense_bonus' => ['nullable', 'integer', 'between:0,99', Rule::requiredIf($request->input('item_type') === 'protection')],
        ]);

        $system = GameSystem::where('code', 'OP')->firstOrFail();
        CatalogEntry::create([
            'game_system_id' => $system->id,
            'owner_id' => auth()->id(),
            'entry_type' => 'item',
            'name' => $data['name'],
            'search_name' => preg_replace('/[^a-z0-9]/', '', Str::ascii(mb_strtolower($data['name']))),
            'summary' => $data['summary'],
            'requirements' => ['item_category' => (string) $data['category']],
            'mechanics' => array_filter([
                'item_type' => $data['item_type'],
                'category' => (string) $data['category'],
                'spaces' => (string) $data['spaces'],
                'damage' => $data['damage'] ?? null,
                'critical' => $data['critical'] ?? null,
                'range' => $data['range'] ?? null,
                'damage_type' => $data['damage_type'] ?? null,
                'defense_bonus' => isset($data['defense_bonus']) ? (string) $data['defense_bonus'] : null,
            ], fn ($value) => $value !== null && $value !== ''),
            'is_homebrew' => true,
        ]);

        return redirect()->route('characters.create')->with('status', 'Item próprio salvo. Ele aparece na lista de equipamento da sua ficha.');
    }
}
