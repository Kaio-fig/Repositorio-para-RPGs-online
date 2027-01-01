@extends('layouts.app')

@section('title', 'Meus personagens — Arca do Aventureiro')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">Sua coleção</p><h1>Meus personagens</h1><p class="muted">As fichas salvas ficam associadas à sua conta.</p></div>
    <a class="button" href="{{ route('characters.create') }}">Criar ficha</a>
</div>
@if ($characters->isEmpty())
    <section class="panel empty-state"><h2>Sua coleção está vazia</h2><p class="muted">Crie uma ficha e escolha as fontes que deseja usar.</p><a class="button" href="{{ route('characters.create') }}">Começar ficha</a></section>
@else
    <div class="card-grid">
        @foreach ($characters as $character)
            <article class="panel character-card"><p class="eyebrow">{{ $character->gameSystem?->name }}</p><h2>{{ $character->name }}</h2><p>{{ $character->gameSystem?->code === 'T20' ? 'Nível '.($character->tormentaDetails?->level ?? '—') : 'NEX '.$character->nex.'%' }}</p><a class="text-link" href="{{ route('characters.show', $character) }}">Abrir ficha →</a></article>
        @endforeach
    </div>
@endif
@endsection
