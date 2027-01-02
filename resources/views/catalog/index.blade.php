@extends('layouts.app')

@php
    $sourceLabel = fn ($source) => $source?->display_name ?? 'Fonte';
    $labels = [
        'race' => 'Raças', 'spell' => 'Magias', 'class' => 'Classes', 'origin' => 'Origens', 'trail' => 'Trilhas',
        'class_power' => 'Poderes de classe', 'trail_power' => 'Poderes de trilha',
        'general_power' => 'Poderes gerais', 'granted_power' => 'Poderes concedidos', 'tormenta_power' => 'Poderes da Tormenta', 'paranormal_power' => 'Poderes paranormais',
        'sacrifice_power' => 'Poderes especiais', 'ritual' => 'Rituais',
        'item' => 'Itens', 'item_modification' => 'Modificações', 'skill' => 'Perícias',
    ];
@endphp

@section('system-code', $system->code)

@section('title', 'Catálogo — Arca do Aventureiro')

@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ $system->name }}</p><h1>Catálogo de regras</h1></div><a class="button" href="{{ route('characters.create', ['system' => $system->code]) }}">Montar personagem</a></div>

@include('partials.system-picker', ['destination' => 'catalog.index'])
<form method="get" action="{{ route('catalog.index') }}" class="panel search-panel">
    <input type="hidden" name="system" value="{{ $system->code }}">
    <label>Buscar nome<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80" placeholder="Ex.: Combatente, ritual, trilha"></label>
    <label>Tipo<select name="type"><option value="">Todos os tipos</option>@foreach ($types as $type)<option value="{{ $type }}" {{ ($filters['type'] ?? '') === $type ? 'selected' : '' }}>{{ $labels[$type] ?? $type }}</option>@endforeach</select></label>
    <label>Fonte<select name="source"><option value="">Todos os livros</option>@foreach ($sources as $source)<option value="{{ $source->id }}" {{ (string) ($filters['source'] ?? '') === (string) $source->id ? 'selected' : '' }}>{{ $sourceLabel($source) }}</option>@endforeach</select></label>
    <button class="button" type="submit">Filtrar</button>
</form>

<p class="muted result-count">{{ $entries->total() }} opções encontradas</p>
<div class="catalog-list">
    @forelse ($entries as $entry)
        <article class="panel catalog-card">
            <div class="catalog-card-heading"><div><p class="eyebrow">{{ $labels[$entry->entry_type] ?? $entry->entry_type }}</p><h2>{{ $entry->name }}</h2></div><span class="source-pill">{{ $entry->is_homebrew ? 'Homebrew próprio' : $sourceLabel($entry->source) }}</span></div>
            @if (in_array($entry->entry_type, ['class_power', 'trail_power', 'general_power', 'granted_power', 'tormenta_power', 'paranormal_power', 'sacrifice_power', 'item', 'item_modification'], true) && $entry->summary)
                <p>{{ $entry->summary }}</p>
            @endif
            @if ($entry->entry_type === 'spell' && $entry->summary)
                <p>{{ $entry->summary }}</p>
                @if ($entry->source_page)<p class="muted small">Página {{ $entry->source_page }}</p>@endif
            @endif
            @if ($system->code === 'T20' && !empty($entry->mechanics['reference_only']))
                <p class="muted small">Página {{ $entry->source_page }} · {{ $entry->mechanics['reference_reason'] ?? 'Disponível apenas para consulta' }}.</p>
            @endif
            @if ($system->code === 'T20' && in_array($entry->entry_type, ['class_power', 'general_power', 'granted_power', 'tormenta_power'], true))
                @if ($entry->source_page)<p class="muted small">Página {{ $entry->source_page }}</p>@endif
                @if (in_array($entry->mechanics['category'] ?? '', ['group', 'distinction'], true))
                    <p class="muted small">Disponível apenas para consulta.</p>
                @endif
                <p class="muted small">Requisitos: {{ \App\Services\TormentaPowerRules::describe($entry->requirements ?? []) }}</p>
            @endif
        </article>
    @empty
        <section class="panel empty-state"><h2>Nenhuma opção encontrada</h2><p class="muted">Tente outro nome ou remova um filtro.</p></section>
    @endforelse
</div>
<div class="pagination-wrap">{{ $entries->links() }}</div>
@endsection
