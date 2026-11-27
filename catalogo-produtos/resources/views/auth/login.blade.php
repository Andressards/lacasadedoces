@extends('layouts.painel')

@section('titulo', 'Entrar')

@section('content')
<main class="pagina-entrar">
    <form action="{{ route('login.submit') }}" method="POST" class="cartao-entrar">
        @csrf
        <img src="/img/logo_lacasadedoces-removebg-preview.png" alt="La Casa de Doces">
        <h1>Painel da loja</h1>

        @if(session('error'))
            <div class="alerta alerta-erro" role="alert">{{ session('error') }}</div>
        @endif
        @error('email')
            <div class="alerta alerta-erro" role="alert">{{ $message }}</div>
        @enderror

        <label class="campo">Email
            <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </label>
        <label class="campo">Senha
            <input type="password" name="password" autocomplete="current-password" required>
            @error('password')<span class="erro-campo">{{ $message }}</span>@enderror
        </label>
        <button type="submit" class="botao botao-escuro botao-grande botao-bloco">Entrar</button>
        <a href="{{ route('catalogo.index') }}" class="botao botao-claro botao-bloco">Voltar ao catálogo</a>
    </form>
</main>
@endsection
