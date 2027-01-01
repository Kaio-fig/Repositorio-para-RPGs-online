@extends('layouts.app')

@section('title', 'Entrar — Arca do Aventureiro')

@section('content')
<section class="panel auth-panel">
    <p class="eyebrow">Sua mesa começa aqui</p>
    <h1>Entrar</h1>
    <p class="muted">Acesse seus personagens e suas escolhas de regras.</p>
    @if ($errors->any()) <div class="error-box" role="alert">{{ $errors->first() }}</div> @endif
    <form method="post" action="{{ route('login.store') }}" class="form-stack">
        @csrf
        <label>E-mail<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Senha<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="button" type="submit">Entrar</button>
    </form>
    <p class="form-foot">Ainda não tem conta? <a href="{{ route('register') }}">Criar conta</a></p>
</section>
@endsection
