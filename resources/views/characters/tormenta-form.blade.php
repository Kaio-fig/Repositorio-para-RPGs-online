@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sheet-builder.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tormenta-sheet.css') }}">
@endpush

@php
    $editing = (bool) $character;
    $submitted = old('system') === 'T20';
    $value = fn ($key, $default = null) => old($key, $submitted ? $default : ($selected[$key] ?? $default));
    $checked = fn ($key, $id) => in_array((string) $id, array_map('strval', $value($key, []) ?? []), true);
    $attributeLabels = ['strength' => 'Força', 'dexterity' => 'Destreza', 'constitution' => 'Constituição', 'intelligence' => 'Inteligência', 'wisdom' => 'Sabedoria', 'charisma' => 'Carisma'];
    $groups = [
        'class_skill_ids' => ['Perícias de classe', ['skill']],
        'bonus_skill_ids' => ['Perícias por Inteligência', ['skill']],
        'race_benefit_ids' => ['Versatilidade racial', ['skill', 'general_power']],
        'origin_benefit_ids' => ['Benefícios de origem', ['skill', 'general_power']],
        'power_ids' => ['Poderes de nível', ['general_power', 'class_power', 'tormenta_power']],
        'granted_power_ids' => ['Poder concedido', ['granted_power']],
        'spell_ids' => ['Magias conhecidas', ['spell']],
        'memorized_spell_ids' => ['Magias memorizadas', ['spell']],
        'item_ids' => ['Equipamento', ['item']],
    ];
@endphp
@section('system-code', 'T20')
@section('title', 'Ficha de Tormenta20 — Arca do Aventureiro')
@section('content')
<div class="page-heading"><p class="eyebrow">Tormenta20</p><h1>{{ $editing ? 'Editar ficha' : 'Nova ficha' }}</h1></div>
@if ($errors->any())
    <div class="error-box" role="alert"><strong>Confira os campos</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<form method="post" action="{{ $editing ? route('characters.update', $character) : route('characters.store') }}" class="builder-form t20-sheet" id="t20-sheet">
    @csrf
    @if ($editing) @method('PUT') @endif
    <input type="hidden" name="system" value="T20">
    @unless ($editing)
        @include('partials.system-picker', ['destination' => 'characters.create'])
    @endunless
    <div class="sheet-layout">
        <aside class="sheet-sidebar panel t20-sidebar">
            <p class="eyebrow">Tormenta20</p>
            <label>Nome<input name="name" value="{{ old('name', $character?->name) }}" maxlength="100" required></label>
            <div class="t20-resources" aria-live="polite">
                <div><span>Vida</span><strong id="t20-hp">—</strong><small>PV</small></div>
                <div><span>Mana</span><strong id="t20-mana">—</strong><small>PM</small></div>
            </div>
            <p class="muted small">Prévia dos recursos máximos.</p>
        </aside>
        <div class="sheet-main">
            <section class="panel form-section">
                <h2>Identidade</h2>
                <div class="form-grid">
                    @foreach (['race_entry_id' => ['Raça', 'race'], 'class_entry_id' => ['Classe', 'class'], 'origin_entry_id' => ['Origem', 'origin']] as $field => [$label, $type])
                        <label>{{ $label }}
                            <select name="{{ $field }}" id="t20-{{ $type }}" required>
                                <option value="">Selecione</option>
                                @foreach ($entries->where('entry_type', $type)->reject(fn ($entry) => $type === 'class' && !empty($entry->mechanics['reference_only'])) as $entry)
                                    <option value="{{ $entry->id }}" data-name="{{ $entry->name }}" data-mechanics="{{ json_encode($entry->mechanics) }}" {{ (string) $value($field) === (string) $entry->id ? 'selected' : '' }}>{{ $entry->name }}</option>
                                @endforeach
                            </select>
                            @if ($type === 'class')
                                <small>Variantes de Heróis de Arton estão disponíveis no catálogo para consulta. A criação de fichas com essas variantes ainda não está disponível.</small>
                            @endif
                        </label>
                    @endforeach
                    <label>Nível<input name="level" id="t20-level" type="number" min="1" max="20" value="{{ $value('level', 1) }}" required></label>
                    <label id="t20-path-label">Caminho do Arcanista
                        <select name="casting_path" id="t20-path"><option value="">Selecione</option><option value="mago" {{ $value('casting_path') === 'mago' ? 'selected' : '' }}>Mago</option><option value="divina" {{ $value('casting_path') === 'divina' ? 'selected' : '' }}>Divina</option></select>
                    </label>
                    <label>Divindade (opcional)
                        <select name="deity" id="t20-deity">
                            <option value="">Sem divindade</option>
                            @foreach (\App\Services\TormentaPowerRules::deitiesFor('Humano', '') as $deity)
                                @php
                                    $pairs = [];
                                    foreach (['Humano', 'Elfo'] as $raceName) {
                                        foreach (['Guerreiro', 'Arcanista', 'Clérigo'] as $className) {
                                            if (in_array($deity, \App\Services\TormentaPowerRules::deitiesFor($raceName, $className), true)) $pairs[] = $raceName.'|'.$className;
                                        }
                                    }
                                @endphp
                                <option value="{{ $deity }}" data-pairs="{{ json_encode($pairs) }}" {{ $value('deity') === $deity ? 'selected' : '' }}>{{ $deity }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </section>
            <section class="panel form-section">
                <h2>Atributos</h2>
                <p class="muted small">Distribua até 10 pontos antes dos bônus raciais. Custos para −1, 0, 1, 2, 3 e 4 são −1, 0, 1, 2, 4 e 7.</p>
                <div class="t20-attributes">
                    @foreach ($attributeLabels as $key => $label)
                        <label>{{ $label }}<input type="number" name="attributes[{{ $key }}]" min="-1" max="4" value="{{ old('attributes.'.$key, $selected['attributes'][$key] ?? 0) }}" required data-attribute="{{ $key }}"></label>
                    @endforeach
                </div>
                <fieldset id="t20-human"><legend>Três bônus de +1 do Humano</legend>
                    <div class="t20-options">
                        @foreach ($attributeLabels as $key => $label)
                            <label class="t20-choice"><input type="checkbox" name="human_bonus[]" value="{{ $key }}" {{ $checked('human_bonus', $key) ? 'checked' : '' }}>{{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
            </section>
            <p id="t20-spell-notice" class="muted small" role="status"></p>
            @foreach ($groups as $field => [$label, $types])
                <section class="panel form-section t20-group" data-group="{{ $field }}" @if (in_array($field, ['power_ids', 'granted_power_ids', 'spell_ids', 'memorized_spell_ids', 'item_ids'], true)) data-catalog-picker="{{ $label }}" @endif @if (in_array($field, ['spell_ids', 'memorized_spell_ids'], true)) data-catalog-spells @endif @if ($field === 'item_ids') data-catalog-items @endif>
                    <details {{ in_array($field, ['class_skill_ids', 'origin_benefit_ids', 'race_benefit_ids'], true) ? 'open' : '' }}>
                        <summary>{{ $label }}</summary>
                        <p class="muted small t20-hint" data-hint="{{ $field }}"></p>
                        <div class="t20-options">
                            @foreach ($entries->whereIn('entry_type', $types)->reject(fn ($entry) => in_array($entry->mechanics['category'] ?? '', ['group', 'distinction'], true) || ($entry->entry_type === 'item' && !empty($entry->mechanics['reference_only']))) as $entry)
                                <label class="t20-choice" data-entry-name="{{ $entry->name }}" data-entry-type="{{ $entry->entry_type }}" data-mechanics="{{ json_encode($entry->mechanics) }}" data-requirements="{{ json_encode($entry->requirements) }}">
                                    <input type="checkbox" name="{{ $field }}[]" value="{{ $entry->id }}" {{ $checked($field, $entry->id) ? 'checked' : '' }}>
                                    <span>{{ $entry->name }}@if ($entry->entry_type === 'spell') <small>· {{ $entry->mechanics['circle'] ?? '?' }}º círculo</small>@endif
                                        @if ($entry->entry_type === 'spell')
                                            <small>· {{ $entry->mechanics['school'] ?? '' }} · {{ $entry->mechanics['mana_cost'] ?? '?' }} PM</small>
                                        @endif
                                        @if ($entry->entry_type === 'item' && $entry->summary)
                                            <small>{{ $entry->summary }}</small>
                                        @endif
                                        @if ($entry->entry_type === 'item' && isset($entry->mechanics['price']))
                                            <small>· T$ {{ number_format($entry->mechanics['price'], 2, ',', '.') }}</small>
                                        @endif
                                        @if (in_array($entry->entry_type, ['general_power', 'class_power', 'granted_power', 'tormenta_power'], true) && $entry->summary)
                                            <small class="power-summary">{{ $entry->summary }}</small>
                                            <small class="power-summary">{{ \App\Services\TormentaPowerRules::describe($entry->requirements ?? []) }}</small>
                                            @if (isset($entry->requirements['configuration']) || isset($entry->requirements['specialization']))
                                                <small class="muted">Consulta — configuração ainda não disponível nesta ficha.</small>
                                            @endif
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </details>
                </section>
            @endforeach
            <section class="panel form-section" id="t20-item-options" hidden>
                <h2>Modificações de equipamento</h2>
                <div id="t20-item-mods"></div>
            </section>
            @php
                $modOptions = [];
                foreach ($entries->where('entry_type', 'item') as $item) {
                    $modOptions[$item->id] = $entries->where('entry_type', 'item_modification')
                        ->filter(fn ($mod) => \App\Services\TormentaEquipmentRules::compatible($item, $mod))
                        ->map(fn ($mod) => ['id' => $mod->id, 'name' => $mod->name, 'summary' => $mod->summary,
                            'choice' => $mod->requirements['choice_label'] ?? null, 'choiceType' => $mod->requirements['choice_type'] ?? null, 'kind' => $mod->mechanics['modification_kind'] ?? ''])
                        ->values()->all();
                }
                $modData = ['options' => $modOptions, 'selected' => old('item_modifications', $selected['item_modifications'] ?? []),
                    'choices' => old('item_modification_choices', $selected['item_modification_choices'] ?? []),
                    'references' => $entries->whereIn('entry_type', ['spell', 'skill'])->map(fn ($e) =>
                        ['id' => $e->id, 'name' => $e->name, 'type' => $e->entry_type])->values()];
            @endphp
            <script type="application/json" id="t20-mod-data">@json($modData)</script>
            <label id="t20-increase-label" hidden>Aumento de Atributo
                <select name="attribute_increase" id="t20-increase">
                    <option value="">Selecione</option>
                    @foreach ($attributeLabels as $key => $label)
                        <option value="{{ $key }}" {{ $value('attribute_increase') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">{{ $editing ? 'Salvar alterações' : 'Salvar ficha' }}</button>
        </div>
    </div>
</form>
<script src="{{ asset('js/tormenta-sheet.js') }}" defer></script>
@endsection
