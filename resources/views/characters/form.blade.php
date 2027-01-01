@extends('layouts.app')

@php
    $editing = (bool) $character;
    $selectedSources = array_map('intval', old('enabled_source_ids', $selectedSourceIds));
    $selectedPowers = array_map('intval', old('power_ids', $selectedPowerIds));
    $selectedRituals = array_map('intval', old('ritual_ids', $selectedRitualIds));
    $selectedSkills = array_map('intval', old('skill_ids', $selectedSkillIds));
    $selectedItems = array_map('intval', old('item_ids', $selectedItemIds));
    $powerLabels = [
        'class_power' => 'Poder de classe', 'trail_power' => 'Habilidade de trilha',
        'general_power' => 'Poder geral', 'paranormal_power' => 'Poder paranormal',
        'sacrifice_power' => 'Poder de sacrifício',
    ];
@endphp

@section('title', ($editing ? 'Editar ficha' : 'Nova ficha') . ' — Arca do Aventureiro')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">Ordem Paranormal</p><h1>{{ $editing ? 'Editar ficha' : 'Nova ficha' }}</h1><p class="muted">Escolha o conjunto de regras e monte sua ficha com opções do catálogo.</p></div>
</div>

@if ($errors->any())
    <div class="error-box" role="alert"><strong>Confira estes campos:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="post" action="{{ $editing ? route('characters.update', $character) : route('characters.store') }}" class="builder-form">
    @csrf
    @if ($editing) @method('PUT') @endif
    <section class="panel form-section">
        <p class="eyebrow">1 · Perfil da ficha</p><h2>Escolha as regras</h2>
        <p class="muted">O livro-base é obrigatório. Suplementos marcados podem fornecer opções para esta ficha.</p>
        <div class="source-grid">
            @foreach ($sources as $source)
                <label class="source-choice" data-source-check="{{ $source->id }}">
                    <input type="checkbox" name="enabled_source_ids[]" value="{{ $source->id }}" {{ in_array((int) $source->id, $selectedSources, true) ? 'checked' : '' }} {{ $source->is_core ? 'data-core-source' : '' }}>
                    <span><strong>{{ $source->name }}</strong><small>{{ $source->edition }}{{ $source->is_core ? ' · obrigatório' : '' }}</small></span>
                </label>
            @endforeach
        </div>
        <div class="form-grid three-columns">
            <label>Nome do personagem<input name="name" value="{{ old('name', $character?->name) }}" maxlength="100" required></label>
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
        <p class="eyebrow">2 · Personagem</p><h2>Classe, trilha e atributos</h2>
        <div class="form-grid three-columns">
            <label>Classe principal
                <select name="class_entry_id" id="main-class" required>
                    <option value="">Escolha uma classe</option>
                    @foreach ($mainClasses as $entry)
                        <option value="{{ $entry->id }}" data-class-name="{{ $entry->name }}" data-source-id="{{ $entry->rule_source_id }}" data-mechanics="{{ json_encode($entry->mechanics, JSON_HEX_APOS | JSON_HEX_QUOT) }}" {{ (int) old('class_entry_id', $mainClassId) === $entry->id ? 'selected' : '' }}>{{ $entry->name }} — {{ $entry->source?->name }}, p. {{ $entry->source_page }}</option>
                    @endforeach
                </select>
            </label>
            <label>Trilha principal
                <select name="trail_entry_id" id="main-trail">
                    <option value="">Escolha uma trilha</option>
                    @foreach ($trails as $entry)
                        <option value="{{ $entry->id }}" data-class="{{ $entry->requirements['class'] ?? '' }}" data-source-id="{{ $entry->rule_source_id }}" {{ (int) old('trail_entry_id', $mainTrailId) === $entry->id ? 'selected' : '' }}>{{ $entry->name }} — {{ $entry->source?->name }}, p. {{ $entry->source_page }}</option>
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
                            <option value="{{ $entry->id }}" data-class="Sobrevivente" data-source-id="{{ $entry->rule_source_id }}" {{ (int) old('survivor_trail_entry_id', $survivorTrailId) === $entry->id ? 'selected' : '' }}>{{ $entry->name }} — {{ $entry->source?->name }}, p. {{ $entry->source_page }}</option>
                        @endif
                    @endforeach
                </select>
            </label>
            <label>Origem
                <select name="origin_entry_id" required>
                    <option value="">Escolha uma origem</option>
                    @foreach ($origins as $entry)
                        <option value="{{ $entry->id }}" data-source-id="{{ $entry->rule_source_id }}" {{ (int) old('origin_entry_id', $character?->origin_entry_id) === $entry->id ? 'selected' : '' }}>{{ $entry->name }} — {{ $entry->source?->name }}, p. {{ $entry->source_page }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="attribute-grid">
            @foreach (['strength' => 'Força', 'agility' => 'Agilidade', 'intellect' => 'Intelecto', 'vigor' => 'Vigor', 'presence' => 'Presença'] as $key => $label)
                <label>{{ $label }}<input type="number" name="{{ $key }}" value="{{ old($key, $character?->$key ?? 1) }}" min="0" max="5" required></label>
            @endforeach
        </div>
        <div class="resource-preview" aria-live="polite"><strong>Recursos máximos previstos</strong><span id="resource-preview-value">Escolha uma classe para calcular.</span></div>
    </section>

    <section class="panel form-section">
        <p class="eyebrow">3 · Poderes e rituais</p><h2>Escolha opções do catálogo</h2>
        <div class="choice-group">
            <h3>Perícias treinadas</h3>
            <div class="choice-list">
                @foreach ($skills as $entry)
                    <label class="catalog-choice" data-source-id="{{ $entry->rule_source_id }}">
                        <input type="checkbox" name="skill_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedSkills, true) ? 'checked' : '' }}>
                        <span><strong>{{ $entry->name }}</strong></span>
                    </label>
                @endforeach
            </div>
        </div>
        <p class="muted">Os requisitos são conferidos novamente ao salvar. A busca abaixo filtra por nome.</p>
        @foreach ($powerLabels as $type => $label)
            <div class="choice-group">
                <div class="choice-heading"><h3>{{ $label }}</h3><input type="search" class="choice-search" placeholder="Buscar {{ mb_strtolower($label) }}" aria-label="Buscar {{ $label }}"></div>
                <div class="choice-list">
                    @foreach ($powers->where('entry_type', $type) as $entry)
                        <label class="catalog-choice" data-source-id="{{ $entry->rule_source_id }}" data-choice-text="{{ mb_strtolower($entry->name.' '.$entry->source?->name) }}" data-requirements="{{ json_encode($entry->requirements ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}">
                            <input type="checkbox" name="power_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedPowers, true) ? 'checked' : '' }}>
                            <span><strong>{{ $entry->name }}</strong><small>{{ $entry->summary }} · {{ $entry->source?->name }}, p. {{ $entry->source_page }}@if ($entry->requirements) · Requisitos: {{ collect($entry->requirements)->map(fn ($value, $key) => is_array($value) ? $key : $key.': '.$value)->implode(', ') }}@endif</small></span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
        <div class="choice-group">
            <div class="choice-heading"><h3>Rituais</h3><input type="search" class="choice-search" placeholder="Buscar ritual" aria-label="Buscar ritual"></div>
            <div class="choice-list">
                @foreach ($rituals as $entry)
                    <label class="catalog-choice" data-source-id="{{ $entry->rule_source_id }}" data-choice-text="{{ mb_strtolower($entry->name.' '.$entry->source?->name) }}" data-requirements="{{ json_encode($entry->requirements ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}">
                        <input type="checkbox" name="ritual_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedRituals, true) ? 'checked' : '' }}>
                        <span><strong>{{ $entry->name }}</strong><small>{{ $entry->mechanics['element'] ?? 'Elemento não informado' }} · {{ $entry->mechanics['circle'] ?? '?' }}º círculo · {{ $entry->source?->name }}, p. {{ $entry->source_page }}</small></span>
                    </label>
                @endforeach
            </div>
        </div>
    </section>

    <section class="panel form-section">
        <p class="eyebrow">4 · Itens e modificações</p><h2>Monte seu equipamento</h2>
        <p class="muted">Marque um item para habilitar suas modificações compatíveis. <a class="text-link" href="{{ route('homebrew-items.create') }}">Criar item próprio</a></p>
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
                <details class="equipment-card" data-source-id="{{ $entry->rule_source_id ?? '' }}" @if ($entry->is_homebrew) data-homebrew="true" @endif data-choice-text="{{ mb_strtolower($entry->name.' '.$entry->source?->name) }}">
                    <summary><label class="catalog-choice"><input type="checkbox" name="item_ids[]" value="{{ $entry->id }}" {{ in_array((int) $entry->id, $selectedItems, true) ? 'checked' : '' }}><span><strong>{{ $entry->name }}</strong><small>{{ $entry->is_homebrew ? 'Homebrew próprio' : $entry->source?->name.', p. '.$entry->source_page }} · {{ $entry->mechanics['item_type'] ?? 'item' }}</small></span></label></summary>
                    @if ($compatibleMods->isNotEmpty())
                        <div class="modification-list"><strong>Modificações possíveis para este item</strong>
                            @foreach ($compatibleMods as $modification)
                                <label data-source-id="{{ $modification->rule_source_id }}"><input type="checkbox" name="item_modifications[{{ $entry->id }}][]" value="{{ $modification->id }}" {{ in_array((int) $modification->id, array_map('intval', $itemModsSelected), true) ? 'checked' : '' }}><span>{{ $modification->name }} <small>({{ $modification->source?->name }}, p. {{ $modification->source_page }})</small></span></label>
                            @endforeach
                        </div>
                    @endif
                </details>
            @endforeach
        </div>
    </section>

    <div class="form-actions"><a class="button button-quiet" href="{{ $editing ? route('characters.show', $character) : route('characters.index') }}">Cancelar</a><button class="button" type="submit">{{ $editing ? 'Salvar ficha' : 'Salvar personagem' }}</button></div>
</form>

<script>
(() => {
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
            let eligible = card.dataset.sourceAllowed !== 'false' && card.dataset.searchMatch !== 'false';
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
            card.hidden = !eligible;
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
        if (!option?.dataset.mechanics) { output.textContent = 'Escolha uma classe para calcular.'; return; }
        const rules = JSON.parse(option.dataset.mechanics);
        const nex = Number(document.getElementById('nex').value);
        const vigor = Number(document.querySelector('[name="vigor"]').value);
        const presence = Number(document.querySelector('[name="presence"]').value);
        const stages = Number(survivorStages.value);
        const advances = Math.floor(nex / 5) - 1 + (nex === 99 ? 1 : 0);
        const hp = Number(rules.hp_initial) + vigor + advances * (Number(rules.hp_per_nex) + vigor) + stages * 2;
        const mode = document.getElementById('resource-mode').value;
        if (mode === 'pd') {
            const pd = Number(rules.pd_initial) + presence + advances * (Number(rules.pd_per_nex) + presence) + stages * 2;
            output.textContent = `PV ${hp} · PD ${pd}`;
        } else {
            const pe = Number(rules.pe_initial) + presence + advances * (Number(rules.pe_per_nex) + presence) + stages;
            const sanity = Number(rules.sanity_initial) + advances * Number(rules.sanity_per_nex) + stages * 2;
            output.textContent = `PV ${hp} · PE ${pe} · Sanidade ${sanity}`;
        }
    }
    document.querySelectorAll('#main-class,#nex,#resource-mode,#survivor-stages,[name="vigor"],[name="presence"]').forEach(node => node.addEventListener('input', updatePreview));
    updatePreview();
})();
</script>
@endsection
