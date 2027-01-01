@extends('layouts.app')

@section('title', 'Criar item próprio — Arca do Aventureiro')

@section('content')
<div class="page-heading"><div><p class="eyebrow">Ordem Paranormal</p><h1>Novo item próprio</h1><p class="muted">Este item fica visível apenas para sua conta e pode ser adicionado às suas fichas.</p></div></div>
@if ($errors->any())<div class="error-box" role="alert"><strong>Confira estes campos:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="post" action="{{ route('homebrew-items.store') }}" class="panel form-stack">
    @csrf
    <label>Nome<input name="name" value="{{ old('name') }}" maxlength="180" required></label>
    <label>Descrição curta<textarea name="summary" maxlength="1000" rows="4" required>{{ old('summary') }}</textarea></label>
    <label>Tipo<select name="item_type" id="item-type"><option value="general">Item geral</option><option value="weapon" {{ old('item_type') === 'weapon' ? 'selected' : '' }}>Arma</option><option value="protection" {{ old('item_type') === 'protection' ? 'selected' : '' }}>Proteção</option></select></label>
    <div class="form-grid three-columns"><label>Categoria<input type="number" name="category" min="0" max="4" value="{{ old('category', 0) }}" required></label><label>Espaços<input type="number" name="spaces" min="0" max="99" value="{{ old('spaces', 1) }}" required></label></div>
    <div class="form-grid three-columns" id="weapon-fields"><label>Dano<input name="damage" value="{{ old('damage') }}" maxlength="40" placeholder="Ex.: 1d8"></label><label>Crítico<input name="critical" value="{{ old('critical') }}" maxlength="20" placeholder="Ex.: 19/x2"></label><label>Alcance<input name="range" value="{{ old('range') }}" maxlength="40"></label><label>Tipo de dano<input name="damage_type" value="{{ old('damage_type') }}" maxlength="12"></label></div>
    <div class="form-grid" id="protection-fields"><label>Bônus de defesa<input type="number" name="defense_bonus" min="0" max="99" value="{{ old('defense_bonus') }}"></label></div>
    <div class="form-actions"><a class="button button-quiet" href="{{ route('characters.create') }}">Cancelar</a><button class="button" type="submit">Salvar item</button></div>
</form>
<script>
(() => {
    const type = document.getElementById('item-type');
    const weapons = document.getElementById('weapon-fields');
    const protections = document.getElementById('protection-fields');
    function refresh() { weapons.hidden = type.value !== 'weapon';protections.hidden = type.value !== 'protection'; }
    type.addEventListener('change', refresh);refresh();
})();
</script>
@endsection
