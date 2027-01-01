@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sheet-builder.css') }}">
@endpush

@php
    $editing = (bool) $character;
    $selectedSources = array_map('intval', old('enabled_source_ids', $selectedSourceIds));
    $selectedPowers = array_map('intval', old('power_ids', $selectedPowerIds));
    $selectedRituals = array_map('intval', old('ritual_ids', $selectedRitualIds));
    $selectedSkills = array_map('intval', old('skill_ids', $selectedSkillIds));
    $selectedItems = array_map('intval', old('item_ids', $selectedItemIds));
    $sourceLabel = fn ($source) => $source?->display_name ?? 'Fonte';
    $powerLabels = [
        'class_power' => 'Poder de classe', 'trail_power' => 'Habilidade de trilha',
        'general_power' => 'Poder geral', 'paranormal_power' => 'Poder paranormal',
        'sacrifice_power' => 'Poder de sacrifício',
    ];
@endphp

@section('system-code', $system->code)

@section('title', ($editing ? 'Editar ficha' : 'Nova ficha') . ' — Arca do Aventureiro')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">{{ $system->name }}</p><h1>{{ $editing ? 'Editar ficha' : 'Nova ficha' }}</h1></div>
</div>

@if ($errors->any())
    <div class="error-box" role="alert"><strong>Confira estes campos:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="post" action="{{ $editing ? route('characters.update', $character) : route('characters.store') }}" class="builder-form">
    @csrf
    <input type="hidden" name="system" value="{{ $system->code }}">
    @unless ($editing)
        @include('partials.system-picker', ['destination' => 'characters.create'])
    @endunless
    @if ($editing) @method('PUT') @endif
    <div class="sheet-layout">
        <aside class="sheet-sidebar panel">
            <div class="sheet-portrait" aria-hidden="true"><span id="sheet-initial">{{ mb_strtoupper(mb_substr(old('name', $character?->name ?? '?'), 0, 1)) }}</span></div>
            <label class="sheet-name">Nome do personagem<input name="name" value="{{ old('name', $character?->name) }}" maxlength="100" required></label>
            <p class="sheet-class" id="sheet-class">Escolha uma classe</p>
            <section class="sheet-resources" aria-labelledby="resources-title">
                <h2 id="resources-title">Recursos</h2>
                @include('characters.resource-meters', ['preview' => true, 'mode' => old('resource_mode', $character?->resource_mode ?? 'standard'), 'values' => []])
            </section>
        </aside>
        <div class="sheet-main">
            <nav class="sheet-tabs" aria-label="Seções da ficha" role="tablist">
                <button type="button" role="tab" id="tab-button-ficha" aria-controls="tab-ficha" data-sheet-tab="ficha">Ficha</button>
                <button type="button" role="tab" id="tab-button-poderes" aria-controls="tab-poderes" data-sheet-tab="poderes">Poderes</button>
                <button type="button" role="tab" id="tab-button-rituais" aria-controls="tab-rituais" data-sheet-tab="rituais">Rituais</button>
                <button type="button" role="tab" id="tab-button-equipamento" aria-controls="tab-equipamento" data-sheet-tab="equipamento">Equipamento</button>
            </nav>
            <div id="tab-ficha" role="tabpanel" aria-labelledby="tab-button-ficha">
    <section class="panel form-section">
        <h2>Regras e progressão</h2>
        <details class="rule-sources"><summary>Fontes de regras</summary>
        <div class="source-grid">
            @foreach ($sources as $source)
                <label class="source-choice" data-source-check="{{ $source->id }}">
                    <input type="checkbox" name="enabled_source_ids[]" value="{{ $source->id }}" {{ in_array((int) $source->id, $selectedSources, true) ? 'checked' : '' }} {{ $source->is_core ? 'data-core-source' : '' }}>
                    <span><strong>{{ $sourceLabel($source) }}</strong></span>
                </label>
            @endforeach
        </div>
        </details>
        <div class="form-grid three-columns">
            <label>Progressão
                <select name="progression_mode" id="progression-mode">
                    <option value="nex_patente" {{ old('progression_mode', $character?->progression_mode ?? 'nex_patente') === 'nex_patente' ? 'selected' : '' }}>NEX e patente</option>
                    <option value="nex_only" {{ old('progression_mode', $character?->progression_mode) === 'nex_only' ? 'selected' : '' }}>NEX como único nível</option>
                </select>
            </label>
            <label>Patente <span class="muted small">(usada no modo NEX e patente)</span><input name="rank" value="{{ old('rank', $character?->rank) }}" maxlength="50" placeholder="Ex.: Operador"></label>
            <label>NEX
                <select name="nex" id="nex">
                    @foreach ($nexValues as $nex)<option value="{{ $nex }}" {{ (int) old('nex', $character?->nex ?? 5) === $nex ? 'selected' : '' }}>{{ $nex }}%</option>@endforeach
                </select>
            </label>
            <label>Recursos
                <select name="resource_mode" id="resource-mode">
                    <option value="pe_sanidade" {{ old('resource_mode', $character?->resource_mode ?? 'pe_sanidade') === 'pe_sanidade' ? 'selected' : '' }}>Vida, PE e Sanidade</option>
                    <option value="pd" {{ old('resource_mode', $character?->resource_mode) === 'pd' ? 'selected' : '' }}>Vida e PD</option>
                </select>
            </label>
        </div>
    </section>

    <section class="panel form-section">
        <h2>Classe e atributos</h2>
        <div class="form-grid three-columns">
            <label>Classe principal
                <select name="class_entry_id" id="main-class" required>
                    <option value="">Escolha uma classe</option>
                    @foreach ($mainClasses as $entry)
                        <option value="{{ $entry->id }}" data-class-name="{{ $entry->name }}" data-source-id="{{ $entry->rule_source_id }}" data-mechanics="{{ json_encode($entry->mechanics, JSON_HEX_APOS | JSON_HEX_QUOT) }}" {{ (int) old('class_entry_id', $mainClassId) === $entry->id ? 'selected' : '' }}>{{ $entry->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Trilha principal
                <select name="trail_entry_id" id="main-trail">
                    <option value="">Escolha uma trilha</option>
                    @foreach ($trails as $entry)
                        <option value="{{ $entry->id }}" data-class="{{ $entry->requirements['class'] ?? '' }}" data-source-id="{{ $entry->rule_source_id }}" {{ (int) old('trail_entry_id', $mainTrailId) === $entry->id ? 'selected' : '' }}>{{ $entry->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Estágios suplementares de Sobrevivente
                <select name="survivor_stages" id="survivor-stages">
                    @for ($stage = 0; $stage <= 5; $stage++)<option value="{{ $stage }}" {{ (int) old('survivor_stages', $survivorStages) === $stage ? 'selected' : '' }}>{{ $stage }}</option>@endfor
                </select>
                <small class="muted">Regra própria da Arca: cada estágio soma +2 PV e +1 PE/+2 Sanidade, ou +2 PD.</small>
            </label>
            <label id="survivor-trail-field">Trilha de Sobrevivente
                <select name="survivor_trail_entry_id" id="survivor-trail">
                    <option value="">Escolha uma trilha suplementar</option>
                    @foreach ($trails as $entry)
                        @if (($entry->requirements['class'] ?? '') === 'Sobrevivente')
                            <option value="{{ $entry->id }}" data-class="Sobrevivente" data-source-id="{{ $entry->rule_source_id }}" {{ (int) old('survivor_trail_entry_id', $survivorTrailId) === $entry->id ? 'selected' : '' }}>{{ $entry->name }}</option>
                        @endif
                    @endforeach
                </select>
            </label>
            <label>Origem
                <select name="origin_entry_id" required>
                    <option value="">Escolha uma origem</option>
                    @foreach ($origins as $entry)
                        <option value="{{ $entry->id }}" data-source-id="{{ $entry->rule_source_id }}" {{ (int) old('origin_entry_id', $character?->origin_entry_id) === $entry->id ? 'selected' : '' }}>{{ $entry->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="attribute-grid">
            @foreach (['strength' => 'Força', 'agility' => 'Agilidade', 'intellect' => 'Intelecto', 'vigor' => 'Vigor', 'presence' => 'Presença'] as $key => $label)
                <label>{{ $label }}<input type="number" name="{{ $key }}" value="{{ old($key, $character?->$key ?? 1) }}" min="0" max="5" required></label>
            @endforeach
        </div>
    </section>

        <details class="choice-group choice-fold">
            <summary>Perícias treinadas</summary>
            <div class="choice-list">
                @foreach ($skills as $entry)
                    <label class="catalog-choice" data-source-id="{{ $entry->rule_source_id }}">
                        <input type="checkbox" name="skill_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedSkills, true) ? 'checked' : '' }}>
                        <span><strong>{{ $entry->name }}</strong></span>
                    </label>
                @endforeach
            </div>
        </details>
            </div>
            <div id="tab-poderes" role="tabpanel" aria-labelledby="tab-button-poderes">
    <section class="panel form-section">
        <h2>Poderes e habilidades</h2>
        @foreach ($powerLabels as $type => $label)
            <details class="choice-group choice-fold" data-catalog-picker="{{ $label }}">
                <summary>{{ $label }}</summary>
                <div class="choice-heading"><input type="search" class="choice-search" placeholder="Buscar" aria-label="Buscar {{ $label }}"></div>
                <div class="choice-list">
                    @foreach ($powers->where('entry_type', $type) as $entry)
                        <label class="catalog-choice" data-source-id="{{ $entry->rule_source_id }}" data-choice-text="{{ mb_strtolower($entry->name.' '.$entry->source?->name) }}" data-requirements="{{ json_encode($entry->requirements ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}">
                            <input type="checkbox" name="power_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedPowers, true) ? 'checked' : '' }}>
                            <span><strong>{{ $entry->name }}</strong>@if ($entry->summary)<small class="choice-description">{{ $entry->summary }}</small>@endif</span>
                        </label>
                    @endforeach
                </div>
            </details>
        @endforeach
    </section>
            </div>
            <div id="tab-rituais" role="tabpanel" aria-labelledby="tab-button-rituais">
    <section class="panel form-section"><h2>Rituais</h2>
        <div class="choice-group" data-catalog-picker="Rituais">
            <div class="choice-heading"><input type="search" class="choice-search" placeholder="Buscar ritual" aria-label="Buscar ritual"></div>
            <div class="choice-list">
                @foreach ($rituals as $entry)
                    <label class="catalog-choice" data-source-id="{{ $entry->rule_source_id }}" data-choice-text="{{ mb_strtolower($entry->name.' '.$entry->source?->name) }}" data-requirements="{{ json_encode($entry->requirements ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}">
                        <input type="checkbox" name="ritual_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedRituals, true) ? 'checked' : '' }}>
                        <span><strong>{{ $entry->name }}</strong><small>{{ $entry->mechanics['element'] ?? 'Elemento não informado' }} · {{ $entry->mechanics['circle'] ?? '?' }}º círculo</small></span>
                    </label>
                @endforeach
            </div>
        </div>
    </section>
            </div>
            <div id="tab-equipamento" role="tabpanel" aria-labelledby="tab-button-equipamento">
    <section class="panel form-section">
        <h2>Equipamento</h2>
        <p class="equipment-help"><a class="text-link" href="{{ route('homebrew-items.create') }}">+ Criar item próprio</a></p>
        <div data-catalog-picker="Equipamento" data-catalog-count-name="item_ids[]">
        <div class="choice-heading"><input type="search" class="choice-search" placeholder="Buscar item" aria-label="Buscar item"></div>
        <div class="choice-list equipment-list">
            @foreach ($items as $entry)
                @php
                    $itemType = $entry->mechanics['item_type'] ?? 'general';
                    $itemModsSelected = old('item_modifications.'.$entry->id, $selectedItemModifications[$entry->id] ?? []);
                    $compatibleMods = $modifications->filter(function ($modification) use ($itemType, $entry) {
                        $required = mb_strtolower((string) ($modification->requirements['item_type'] ?? ''));
                        return match ($required) {
                            'arma' => $itemType === 'weapon',
                            'protecao' => $itemType === 'protection',
                            'acessorio' => $itemType === 'general',
                            'firearm, crossbow' => in_array($entry->mechanics['weapon_family'] ?? '', ['firearm', 'crossbow'], true),
                            default => false,
                        };
                    });
                @endphp
                <div class="equipment-card" data-source-id="{{ $entry->rule_source_id ?? '' }}" @if ($entry->is_homebrew) data-homebrew="true" @endif data-choice-text="{{ mb_strtolower($entry->name.' '.$entry->source?->name) }}">
                    <label class="catalog-choice"><input type="checkbox" name="item_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedItems, true) ? 'checked' : '' }}><span><strong>{{ $entry->name }}</strong>@if ($entry->summary)<small class="choice-description">{{ $entry->summary }}</small>@endif</span></label>
                    @if ($compatibleMods->isNotEmpty())
                        <details class="equipment-modifications"><summary>Modificações</summary>
                        <div class="modification-list"><strong>Modificações possíveis para este item</strong>
                            @foreach ($compatibleMods as $modification)
                                <label data-source-id="{{ $modification->rule_source_id }}"><input type="checkbox" name="item_modifications[{{ $entry->id }}][]" value="{{ $modification->id }}" {{ in_array((int) $modification->id, array_map('intval', $itemModsSelected), true) ? 'checked' : '' }}><span>{{ $modification->name }}</span></label>
                            @endforeach
                        </div>
                        </details>
                    @endif
                </div>
            @endforeach
        </div>
        </div>
    </section>

            </div>
        </div>
    </div>
    <div class="form-actions"><a class="button button-quiet" href="{{ $editing ? route('characters.show', $character) : route('characters.index') }}">Cancelar</a><button class="button" type="submit">{{ $editing ? 'Salvar ficha' : 'Salvar personagem' }}</button></div>
</form>

<script>
(() => {
    const form = document.querySelector('.builder-form');
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('change', () => { dirty = true; });
    form.querySelectorAll('[data-switch-system]').forEach(link => {
        link.addEventListener('click', event => {
            if (link.dataset.switchSystem === @json($system->code)) {
                event.preventDefault();
                return;
            }
            if (dirty && !window.confirm('Trocar de sistema descarta as escolhas específicas desta ficha. Continuar?')) {
                event.preventDefault();
                return;
            }
            try {
                sessionStorage.setItem('arca-new-character-name', form.querySelector('[name="name"]').value);
            } catch (_) {}
        });
    });
    const nameField = form.querySelector('[name="name"]');
    @unless ($editing)
    try {
        const draftName = sessionStorage.getItem('arca-new-character-name');
        if (draftName !== null && !nameField.value) nameField.value = draftName;
        sessionStorage.removeItem('arca-new-character-name');
    } catch (_) {}
    @endunless
    const tabs = [...form.querySelectorAll('[data-sheet-tab]')];
    const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls')));
    function activateTab(index, focus = false) {
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
            panels[i].hidden = i !== index;
        });
        if (focus) tabs[index].focus();
    }
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateTab(index));
        tab.addEventListener('keydown', event => {
            let next = index;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
            else if (event.key === 'Home') next = 0;
            else if (event.key === 'End') next = tabs.length - 1;
            else return;
            event.preventDefault();
            activateTab(next, true);
        });
    });
    const errorFields = @json($errors->keys());
    const errorTab = errorFields.some(field => field.startsWith('power_ids')) ? 1
        : errorFields.some(field => field.startsWith('ritual_ids')) ? 2
        : errorFields.some(field => field.startsWith('item_')) ? 3 : 0;
    activateTab(errorTab);
    form.querySelectorAll('.choice-fold').forEach(group => {
        const summary = group.querySelector('summary');
        const badge = document.createElement('span');
        badge.className = 'selection-count';
        summary.append(badge);
        const updateCount = () => {
            const count = group.querySelectorAll('input[type="checkbox"]:checked').length;
            badge.textContent = count ? String(count) : '';
            badge.hidden = !count;
        };
        group.addEventListener('change', updateCount);
        updateCount();
    });
    form.noValidate = true;
    form.addEventListener('submit', event => {
        const invalid = form.querySelector(':invalid');
        if (!invalid) return;
        event.preventDefault();
        const index = panels.findIndex(panel => panel.contains(invalid));
        if (index >= 0) activateTab(index);
        const details = invalid.closest('details');
        if (details) details.open = true;
        invalid.focus();
        invalid.reportValidity();
    });
    const nameInput = form.querySelector('[name="name"]');
    const updateInitial = () => {
        document.getElementById('sheet-initial').textContent = nameInput.value.trim().charAt(0).toLocaleUpperCase('pt-BR') || '?';
    };
    nameInput.addEventListener('input', updateInitial);
    updateInitial();
    const sourceBoxes = [...document.querySelectorAll('[data-source-check] input')];
    const sourceEnabled = id => sourceBoxes.some(box => box.checked && Number(box.value) === Number(id));
    const classSelect = document.getElementById('main-class');
    const mainTrail = document.getElementById('main-trail');
    const survivorStages = document.getElementById('survivor-stages');
    const survivorTrail = document.getElementById('survivor-trail');
    const survivorTrailField = document.getElementById('survivor-trail-field');
    function filterSources() {
        document.querySelectorAll('[data-source-id]').forEach(node => {
            const enabled = node.dataset.homebrew === 'true' || sourceEnabled(node.dataset.sourceId);
            node.dataset.sourceAllowed = enabled ? 'true' : 'false';
            if (node.tagName === 'OPTION') node.disabled = !enabled;
            else {
                node.hidden = !enabled;
                if (!enabled) {
                    const checkbox = node.querySelector('input[type="checkbox"]');
                    if (checkbox) checkbox.checked = false;
                }
            }
        });
    }
    function filterTrails() {
        const mainName = classSelect.selectedOptions[0]?.dataset.className || '';
        [...mainTrail.options].forEach(option => { if (option.value) option.hidden = option.dataset.class !== mainName; });
        [...survivorTrail.options].forEach(option => { if (option.value) option.hidden = option.dataset.class !== 'Sobrevivente'; });
        const hasStages = Number(survivorStages.value) > 0;
        const mainUnlocked = Number(document.getElementById('nex').value) >= 10;
        mainTrail.disabled = !mainUnlocked;
        mainTrail.required = mainUnlocked;
        if (!mainUnlocked) mainTrail.value = '';
        survivorTrailField.hidden = !hasStages;
        const survivorUnlocked = Number(survivorStages.value) >= 2;
        survivorTrail.required = survivorUnlocked;
        survivorTrail.disabled = !survivorUnlocked;
        if (!survivorUnlocked) survivorTrail.value = '';
    }
    function filterRequirements() {
        const mainName = classSelect.selectedOptions[0]?.dataset.className || '';
        const selectedTrails = [mainTrail, survivorTrail].filter(select => !select.disabled).map(select => select.selectedOptions[0]?.textContent.split(' — ')[0]);
        const nex = Number(document.getElementById('nex').value);
        const stages = Number(survivorStages.value);
        const attributeValues = {
            Agi: Number(document.querySelector('[name="agility"]').value),
            For: Number(document.querySelector('[name="strength"]').value),
            Int: Number(document.querySelector('[name="intellect"]').value),
            Vig: Number(document.querySelector('[name="vigor"]').value),
            Pre: Number(document.querySelector('[name="presence"]').value),
        };
        const circleNex = {1: 5, 2: 25, 3: 55, 4: 85};
        document.querySelectorAll('[data-choice-text]').forEach(card => {
            const requirements = JSON.parse(card.dataset.requirements || '{}');
            let eligible = card.dataset.sourceAllowed !== 'false';
            if (requirements.class === 'Sobrevivente' && stages === 0) eligible = false;
            else if (requirements.class && requirements.class !== 'Sobrevivente' && requirements.class !== mainName) eligible = false;
            if (requirements.trail && !selectedTrails.includes(requirements.trail)) eligible = false;
            if (requirements.nex && nex < Number(requirements.nex)) eligible = false;
            if (requirements.stage && stages < Number(requirements.stage)) eligible = false;
            if (requirements.circle && nex < (circleNex[Number(requirements.circle)] ?? Infinity)) eligible = false;
            const attributeRequirement = String(requirements.text || '').match(/\b(Agi|For|Int|Vig|Pre)\s*(\d+)\b/u);
            if (attributeRequirement && attributeValues[attributeRequirement[1]] < Number(attributeRequirement[2])) eligible = false;
            const checkbox = card.querySelector('input[type="checkbox"]');
            if (!eligible && checkbox.checked) checkbox.checked = false;
            card.hidden = !eligible || card.dataset.searchMatch === 'false';
        });
    }
    document.querySelectorAll('.choice-search').forEach(input => input.addEventListener('input', () => {
        const group = input.closest('.choice-group, section') || document;
        const needle = input.value.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        group.querySelectorAll('[data-choice-text]').forEach(card => {
            const haystack = (card.dataset.choiceText || card.textContent).toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            card.dataset.searchMatch = haystack.includes(needle) ? 'true' : 'false';
        });
        filterRequirements();
    }));
    sourceBoxes.forEach(box => box.addEventListener('change', () => { filterSources();filterRequirements(); }));
    const refreshChoices = () => { filterTrails();filterRequirements(); };
    [classSelect, mainTrail, survivorStages, survivorTrail, document.getElementById('nex')].forEach(node => node.addEventListener('change', refreshChoices));
    document.querySelectorAll('.attribute-grid input').forEach(node => node.addEventListener('input', filterRequirements));
    filterSources();filterTrails();filterRequirements();

    const classOption = () => classSelect.selectedOptions[0];
    function updatePreview() {
        const option = classOption();
        const output = document.getElementById('resource-preview-value');
        document.getElementById('sheet-class').textContent = option?.dataset.className || 'Escolha uma classe';
        const mode = document.getElementById('resource-mode').value;
        const meters = Object.fromEntries([...output.querySelectorAll('[data-resource]')].map(meter => [meter.dataset.resource, meter]));
        const setMeter = (key, value, visible) => {
            meters[key].hidden = !visible;
            meters[key].querySelector('.resource-value').textContent = value ?? '—';
        };
        if (!option?.value || !option.dataset.mechanics) {
            setMeter('health', null, true);
            setMeter('pe', null, mode !== 'pd');
            setMeter('sanity', null, mode !== 'pd');
            setMeter('pd', null, mode === 'pd');
            return;
        }
        const rules = JSON.parse(option.dataset.mechanics);
        const nex = Number(document.getElementById('nex').value);
        const vigor = Number(document.querySelector('[name="vigor"]').value);
        const presence = Number(document.querySelector('[name="presence"]').value);
        const stages = Number(survivorStages.value);
        const advances = Math.floor(nex / 5) - 1 + (nex === 99 ? 1 : 0);
        const hp = Number(rules.hp_initial) + vigor + advances * (Number(rules.hp_per_nex) + vigor) + stages * 2;
        setMeter('health', hp, true);
        if (mode === 'pd') {
            const pd = Number(rules.pd_initial) + presence + advances * (Number(rules.pd_per_nex) + presence) + stages * 2;
            setMeter('pd', pd, true);
            setMeter('pe', null, false);
            setMeter('sanity', null, false);
        } else {
            const pe = Number(rules.pe_initial) + presence + advances * (Number(rules.pe_per_nex) + presence) + stages;
            const sanity = Number(rules.sanity_initial) + advances * Number(rules.sanity_per_nex) + stages * 2;
            setMeter('pe', pe, true);
            setMeter('sanity', sanity, true);
            setMeter('pd', null, false);
        }
    }
    document.querySelectorAll('#main-class,#nex,#resource-mode,#survivor-stages,[name="vigor"],[name="presence"]').forEach(node => node.addEventListener('input', updatePreview));
    updatePreview();
})();
</script>
@endsection
