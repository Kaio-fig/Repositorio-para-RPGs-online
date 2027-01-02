@extends('layouts.app')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tormenta-sheet.css') }}">
@endpush
@section('system-code', 'T20')
@section('title', $character->name.' — Tormenta20')
@section('content')
<div class="page-heading"><p class="eyebrow">Tormenta20</p><h1>{{ $character->name }}</h1><p>{{ $details->race->name }} · {{ $class->name }} · Nível {{ $details->level }} · {{ $character->origin?->name }}</p></div>
<div class="t20-show">
    <section class="panel">
        <div class="t20-resources">
            <div><span>Vida</span><strong>{{ $character->current_hp }} / {{ $maxima['hp'] }}</strong><small>PV</small></div>
            <div><span>Mana</span><strong>{{ $details->current_mana }} / {{ $maxima['mana'] }}</strong><small>PM</small></div>
        </div>
        <div class="t20-attributes">
            @foreach (['strength' => 'Força', 'dexterity' => 'Destreza', 'constitution' => 'Constituição', 'intelligence' => 'Inteligência', 'wisdom' => 'Sabedoria', 'charisma' => 'Carisma'] as $key => $label)
                <div><small>{{ $label }}</small><strong>{{ $attributes[$key] }}</strong></div>
            @endforeach
        </div>
    </section>
    <section class="panel">
        <h2>Perícias treinadas</h2>
        <div class="t20-options">
            @foreach ($character->skills as $skill)
                @php
                    $attribute = $skill->mechanics['attribute'] ?? null;
                    $training = $trainingBonus;
                    $racial = $details->race->mechanics['skill_bonus'][$skill->name] ?? 0;
                    $bonus = ($attributes[$attribute] ?? 0) + $training + intdiv($details->level, 2) + $racial;
                @endphp
                <div class="t20-choice">{{ $skill->name }} <strong>{{ $bonus >= 0 ? '+' : '' }}{{ $bonus }}</strong></div>
            @endforeach
        </div>
    </section>
    @foreach (['Poderes' => $character->powers, 'Magias conhecidas' => $character->spells, 'Equipamento' => $character->items->map(fn ($item) => $item->entry)] as $label => $entries)
        <section class="panel"><h2>{{ $label }}</h2><p>{{ $entries->pluck('name')->join(' · ') ?: 'Nenhum' }}</p></section>
    @endforeach
    @if ($character->items->contains(fn ($item) => $item->modifications->isNotEmpty()))
        <section class="panel"><h2>Modificações</h2>
            @foreach ($character->items as $item)
                @if ($item->modifications->isNotEmpty())
                    <p>{{ $item->entry->name }}</p>
                    <ul>
                        @foreach ($item->modifications as $mod)
                            @php
                                $choice = $details->choices['item_modification_choices'][$item->entry_id][$mod->id] ?? null;
                                $display = isset($mod->requirements['choice_type']) ? ($referenceNames->get($choice) ?? 'Escolha indisponível') : $choice;
                            @endphp
                            <li>{{ $mod->name }}{{ $display ? ' · '.$display : '' }}</li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </section>
    @endif
    @if ($details->casting_path === 'mago')
        <section class="panel"><h2>Magias memorizadas</h2><p>{{ $character->spells->whereIn('id', $details->choices['memorized_spell_ids'] ?? [])->pluck('name')->join(' · ') }}</p></section>
    @endif
    <a class="button" href="{{ route('characters.edit', $character) }}">Editar ficha</a>
    <a class="text-link" href="{{ route('characters.index') }}">Voltar aos personagens</a>
</div>
@endsection
