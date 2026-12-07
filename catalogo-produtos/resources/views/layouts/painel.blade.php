<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@hasSection('titulo')@yield('titulo') · @endif Painel · La Casa de Doces</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- Bootstrap continua carregado para os formulários do painel; o tema vem por cima --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tema.css') }}?v={{ filemtime(public_path('css/tema.css')) }}">
</head>
<body>
@auth
@php($pedidosEmAberto = \App\Models\Pedido::whereIn('status', \App\Enums\StatusPedido::emAberto())->count())
<div class="painel">
    <aside class="painel-menu">
        <a href="{{ route('pedidos.gerenciar') }}" class="painel-marca">
            <img src="/img/logo_lacasadedoces-removebg-preview.png" alt="">
            <span><strong>La Casa de Doces</strong><small>Painel da loja</small></span>
        </a>
        <nav class="painel-nav" aria-label="Painel">
            <a href="{{ route('pedidos.gerenciar') }}" @if(request()->routeIs('pedidos.gerenciar', 'pedidos.edit', 'pedido.criar')) aria-current="page" @endif>
                @include('partials.icone', ['nome' => 'pedidos'])
                Pedidos
                @if($pedidosEmAberto)<span class="contador-carrinho">{{ $pedidosEmAberto }}</span>@endif
            </a>
            <a href="{{ route('produtos.index') }}" @if(request()->routeIs('produtos.index', 'produtos.create', 'produtos.produtos_create', 'produtos.edit')) aria-current="page" @endif>
                @include('partials.icone', ['nome' => 'produtos'])
                Produtos
            </a>
            <a href="{{ route('produtos.configuracoes.index') }}" @if(request()->routeIs('produtos.configuracoes.*')) aria-current="page" @endif>
                @include('partials.icone', ['nome' => 'opcoes'])
                Opções
            </a>
            <a href="{{ route('categorias.index') }}" @if(request()->routeIs('categorias.*')) aria-current="page" @endif>
                @include('partials.icone', ['nome' => 'categorias'])
                Categorias
            </a>
            <a href="{{ route('pedidos.historico') }}" @if(request()->routeIs('pedidos.historico')) aria-current="page" @endif>
                @include('partials.icone', ['nome' => 'historico'])
                Histórico
            </a>
            <a href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>
                @include('partials.icone', ['nome' => 'usuarios'])
                Usuários
            </a>
        </nav>
        <div class="painel-rodape-menu">
            <a href="{{ route('catalogo.index') }}" target="_blank" rel="noopener">Ver catálogo</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit">Sair</button>
            </form>
        </div>
    </aside>

    <main class="painel-conteudo">
        @include('partials.alertas')
        @yield('content')
    </main>
</div>
@else
    @yield('content')
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/loja.js') }}?v={{ filemtime(public_path('js/loja.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
