<?php

namespace App\Http\Controllers;

use App\Models\CatalogEntry;
use App\Models\GameSystem;
use App\Models\RuleSource;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const TYPES = [
        'class', 'origin', 'trail', 'class_power', 'trail_power', 'general_power',
        'granted_power', 'tormenta_power', 'paranormal_power', 'sacrifice_power', 'ritual', 'item', 'item_modification', 'skill', 'race', 'spell',
    ];

    public function index(Request $request): View
    {
        $system = GameSystem::forCode($request->query('system', 'OP'));
        $systems = GameSystem::whereIn('code', GameSystem::CODES)->orderBy('code')->get();
        $sources = RuleSource::where('game_system_id', $system->id)->orderBy('name')->get();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', Rule::in(self::TYPES)],
            'source' => ['nullable', 'integer', Rule::exists('rule_sources', 'id')->where('game_system_id', $system->id)],
        ]);

        $entries = CatalogEntry::with('source')
            ->where('game_system_id', $system->id)
            ->where(function ($query) {
                $query->whereNull('owner_id')->orWhere('owner_id', auth()->id());
            })
            ->when($filters['q'] ?? null, function ($query, string $search) {
                $normalized = Str::ascii(mb_strtolower($search));
                $normalized = preg_replace('/[^a-z0-9]/', '', $normalized);
                $query->where('search_name', 'like', '%'.$normalized.'%');
            })
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('entry_type', $type))
            ->when($filters['source'] ?? null, fn ($query, int $sourceId) => $query->where('rule_source_id', $sourceId))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('catalog.index', [
            'system' => $system,
            'systems' => $systems,
            'entries' => $entries,
            'sources' => $sources,
            'types' => self::TYPES,
            'filters' => $filters,
        ]);
    }
}
