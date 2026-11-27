<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('titulo')@yield('titulo') · @endif La Casa de Doces</title>
    <meta name="description" content="Bolos, doces e salgados sob encomenda. Monte seu pedido e confirme pelo WhatsApp.">
    <link rel="icon" href="/favicon.ico">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tema.css') }}?v={{ filemtime(public_path('css/tema.css')) }}">
</head>
<body>
@php($quantidadeCarrinho = (int) collect(session('carrinho', []))->sum('quantidade'))

<header class="topo">
    <div class="loja-container topo-interno">
        <a href="{{ route('catalogo.index') }}" class="topo-logo" aria-label="La Casa de Doces, página inicial">
            <img src="/img/logo_lacasadedoces-removebg-preview.png" alt="La Casa de Doces">
        </a>
        <nav class="topo-nav" aria-label="Principal">
            <a href="{{ route('catalogo.index') }}#cardapio">Cardápio</a>
            <a href="{{ route('catalogo.index') }}#como-pedir">Como pedir</a>
            <a href="{{ route('catalogo.index') }}#sobre">Sobre</a>
            <a href="#contato">Contato</a>
        </nav>
        <a href="{{ route('catalogo.carrinho') }}" class="botao-carrinho">
            @include('partials.icone', ['nome' => 'sacola'])
            Carrinho
            @if($quantidadeCarrinho > 0)
                <span class="contador-carrinho"><span class="visualmente-oculto">com</span> {{ $quantidadeCarrinho }} <span class="visualmente-oculto">{{ $quantidadeCarrinho === 1 ? 'item' : 'itens' }}</span></span>
            @endif
        </a>
    </div>
</header>

<main id="conteudo" class="loja-main @yield('classe_main')">
    @yield('content')
</main>

<footer class="rodape" id="contato">
    <div class="loja-container rodape-interno">
        <div class="rodape-bloco">
            <p class="rodape-marca">La Casa de Doces</p>
            <p class="texto-claro">Pedidos sob encomenda, das {{ config('loja.hora_abertura') }} às {{ config('loja.hora_fechamento') }}.</p>
            @if(config('loja.cidade'))
                <p class="texto-claro">{{ config('loja.cidade') }}</p>
            @endif
        </div>
        <div class="rodape-bloco">
            <p><strong>Contato</strong></p>
            <a href="https://wa.me/{{ preg_replace('/\D/', '', (string) config('loja.whatsapp')) }}" target="_blank" rel="noopener">WhatsApp</a>
            @if(config('loja.instagram'))
                <a href="https://www.instagram.com/{{ ltrim(config('loja.instagram'), '@') }}" target="_blank" rel="noopener">Instagram {{ '@'.ltrim(config('loja.instagram'), '@') }}</a>
            @endif
            @if(config('loja.email'))
                <a href="mailto:{{ config('loja.email') }}">{{ config('loja.email') }}</a>
            @endif
        </div>
        <div class="rodape-bloco">
            <p><strong>Loja</strong></p>
            <a href="{{ route('login') }}" class="texto-claro">Área da loja</a>
        </div>
    </div>
</footer>

<script src="{{ asset('js/loja.js') }}?v={{ filemtime(public_path('js/loja.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
