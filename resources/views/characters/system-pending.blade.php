@extends('layouts.app')

@section('system-code', $system->code)
@section('title', 'Tormenta20 — Arca do Aventureiro')

@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ $system->name }}</p><h1>Nova ficha</h1></div></div>
@include('partials.system-picker', ['destination' => 'characters.create'])
<section class="panel empty-state">
    <h2>Ficha em preparação</h2>
    <p>A criação de personagens de Tormenta20 será disponibilizada na próxima etapa.</p>
    <a class="button button-quiet" href="{{ route('catalog.index', ['system' => $system->code]) }}">Consultar catálogo</a>
</section>
@endsection
