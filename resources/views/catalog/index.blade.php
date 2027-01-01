@extends('layouts.app')

@php
    $labels = [
        'class' => 'Classes', 'origin' => 'Origens', 'trail' => 'Trilhas',
        'class_power' => 'Poderes de classe', 'trail_power' => 'Poderes de trilha',
        'general_power' => 'Poderes gerais', 'paranormal_power' => 'Poderes paranormais',
        'sacrifice_power' => 'Poderes especiais', 'ritual' => 'Rituais',
        'item' => 'Itens', 'item_modification' => 'Modificações', 'skill' => 'Perícias',
    ];
@endphp

@section('title', 'Catálogo — Arca do Aventureiro')

@section('content')
<div class="page-heading"><div><p class="eyebrow">Ordem Paranormal</p><h1>Catálogo de regras</h1><p class="muted">Pesquise por nome e filtre por tipo ou livro. Cada opção aponta para sua fonte e página.</p></div><a class="button" href="{{ route('characters.create') }}">Montar personagem</a></div>

<form method="get" action="{{ route('catalog.index') }}" class="panel search-panel">
    <label>Buscar nome<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="80" placeholder="Ex.: Combatente, ritual, trilha"></label>
    <label>Tipo<select name="type"><option value="">Todos os tipos</option>@foreach ($types as $type)<option value="{{ $type }}" {{ ($filters['type'] ?? '') === $type ? 'selected' : '' }}>{{ $labels[$type] ?? $type }}</option>@endforeach</select></label>
    <label>Fonte<select name="source"><option value="">Todos os livros</option>@foreach ($sources as $source)<option value="{{ $source->id }}" {{ (string) ($filters['source'] ?? '') === (string) $source->id ? 'selected' : '' }}>{{ $source->name }} · {{ $source->edition }}</option>@endforeach</select></label>
    <button class="button" type="submit">Filtrar</button>
</form>

<p class="muted result-count">{{ $entries->total() }} opções encontradas</p>
<div class="catalog-list">
    @forelse ($entries as $entry)
        <article class="panel catalog-card">
            <div class="catalog-card-heading"><div><p class="eyebrow">{{ $labels[$entry->entry_type] ?? $entry->entry_type }}</p><h2>{{ $entry->name }}</h2></div><span class="source-pill">{{ $entry->is_homebrew ? 'Homebrew próprio' : $entry->source?->name.' · p. '.$entry->source_page }}</span></div>
            <p>{{ $entry->summary }}</p>
            @if ($entry->requirements)<p class="catalog-meta"><strong>Requisitos:</strong> {{ collect($entry->requirements)->map(fn ($value, $key) => is_array($value) ? $key : $key.': '.$value)->implode(' · ') }}</p>@endif
            @if ($entry->mechanics)<p class="catalog-meta"><strong>Dados:</strong> {{ collect($entry->mechanics)->map(fn ($value, $key) => is_array($value) ? $key : $key.': '.$value)->implode(' · ') }}</p>@endif
        </article>
    @empty
        <section class="panel empty-state"><h2>Nenhuma opção encontrada</h2><p class="muted">Tente outro nome ou remova um filtro.</p></section>
    @endforelse
</div>
<div class="pagination-wrap">{{ $entries->links() }}</div>
@endsection
