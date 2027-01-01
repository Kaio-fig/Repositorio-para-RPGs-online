@extends('layouts.app')

@section('title', 'Criar conta — Arca do Aventureiro')

@section('content')
<section class="panel auth-panel">
    <p class="eyebrow">Bem-vindo à Arca</p>
    <h1>Criar conta</h1>
    <p class="muted">Cada conta mantém seus próprios personagens separados.</p>
    @if ($errors->any()) <div class="error-box" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="post" action="{{ route('register.store') }}" class="form-stack">
        @csrf
        <label>Nome<input type="text" name="nome_usuario" value="{{ old('nome_usuario') }}" maxlength="50" required autocomplete="name"></label>
        <label>E-mail<input type="email" name="email" value="{{ old('email') }}" maxlength="100" required autocomplete="email"></label>
        <label>Senha<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
        <label>Confirme a senha<input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
        <button class="button" type="submit">Criar conta</button>
    </form>
    <p class="form-foot">Já tem conta? <a href="{{ route('login') }}">Entrar</a></p>
</section>
@endsection
