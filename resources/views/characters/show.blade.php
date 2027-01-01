@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sheet-builder.css') }}">
@endpush

@php
    $mainClass = $character->classProgressions->firstWhere('role', 'main');
    $supplementalClass = $character->classProgressions->firstWhere('role', 'supplemental');
@endphp

@section('title', $character->name . ' — Arca do Aventureiro')

@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ $character->gameSystem?->name }} · NEX {{ $character->nex }}%</p><h1>{{ $character->name }}</h1><p class="muted">{{ $mainClass?->classEntry?->name }}{{ $mainClass?->trailEntry ? ' · '.$mainClass->trailEntry->name : '' }}{{ $supplementalClass ? ' · '.$supplementalClass->classEntry?->name.($supplementalClass->trailEntry ? ' · '.$supplementalClass->trailEntry->name : '').': '.$supplementalClass->stage_count.' estágio(s)' : '' }}</p></div><a class="button" href="{{ route('characters.edit', $character) }}">Editar ficha</a></div>

<section class="panel form-section"><h2>Recursos máximos</h2>
    @include('characters.resource-meters', ['mode' => $character->resource_mode, 'values' => $maxima])
<div class="attribute-grid compact-attributes">@foreach (['strength' => 'Força', 'agility' => 'Agilidade', 'intellect' => 'Intelecto', 'vigor' => 'Vigor', 'presence' => 'Presença'] as $key => $label)<div><small>{{ $label }}</small><strong>{{ $character->$key }}</strong></div>@endforeach</div>
<p class="muted">{{ $character->resource_mode === 'pd' ? 'Modo Vida e PD' : 'Modo Vida, PE e Sanidade' }} · {{ $character->progression_mode === 'nex_only' ? 'NEX como único nível' : 'NEX e patente'.($character->rank ? ' · '.$character->rank : '') }}</p></section>

<div class="two-column-content">
    <section class="panel"><p class="eyebrow">Origem</p><h2>{{ $character->origin?->name ?? '—' }}</h2></section>
    <section class="panel"><p class="eyebrow">Fontes habilitadas</p><ul class="plain-list">@foreach ($character->ruleSources as $source)<li>{{ $source->is_core ? 'Ordem Paranormal' : (str_contains($source->name, 'Sobrevivendo') ? 'Sobrevivendo ao Horror' : 'Arquivos Secretos') }}</li>@endforeach</ul></section>
</div>

<section class="panel form-section"><p class="eyebrow">Perícias</p><h2>Perícias treinadas</h2><p>{{ $character->skills->pluck('name')->implode(', ') ?: 'Nenhuma selecionada.' }}</p></section>
<section class="panel form-section"><p class="eyebrow">Poderes</p><h2>Escolhas registradas</h2>@if ($character->powers->isEmpty())<p class="muted">Nenhum poder selecionado.</p>@else<ul class="catalog-selected">@foreach ($character->powers as $entry)<li><strong>{{ $entry->name }}</strong><span>{{ $entry->summary }}</span></li>@endforeach</ul>@endif</section>
<section class="panel form-section"><p class="eyebrow">Rituais</p><h2>Rituais escolhidos</h2>@if ($character->rituals->isEmpty())<p class="muted">Nenhum ritual selecionado.</p>@else<ul class="catalog-selected">@foreach ($character->rituals as $entry)<li><strong>{{ $entry->name }}</strong></li>@endforeach</ul>@endif</section>
<section class="panel form-section"><p class="eyebrow">Equipamento</p><h2>Itens e modificações</h2>@if ($character->items->isEmpty())<p class="muted">Nenhum item selecionado.</p>@else<ul class="catalog-selected">@foreach ($character->items as $item)<li><strong>{{ $item->entry?->name }}</strong><span>{{ $item->modifications->pluck('name')->join(', ') ?: 'Sem modificações' }} · {{ $item->entry?->summary }}</span></li>@endforeach</ul>@endif</section>
<form method="post" action="{{ route('characters.destroy', $character) }}" onsubmit="return confirm('Remover esta ficha?')">@csrf @method('DELETE')<button class="button button-danger" type="submit">Remover ficha</button></form>
@endsection
