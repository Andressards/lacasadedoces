@extends('layouts.loja')

@section('titulo', 'Cardápio')

@section('content')
<div class="loja-container">
    <section class="hero" id="inicio">
        <div class="hero-texto">
            <p class="sobretitulo">Confeitaria artesanal</p>
            <h1>Cada mordida, um momento de felicidade</h1>
            <p class="hero-descricao">Bolos, doces e salgados feitos sob encomenda. Monte o seu pedido, escolha os sabores e confirme tudo pelo WhatsApp.</p>
            <div class="hero-acoes">
                <a href="#cardapio" class="botao botao-primario botao-grande">Ver cardápio</a>
                <a href="https://wa.me/{{ preg_replace('/\D/', '', (string) config('loja.whatsapp')) }}" class="botao botao-contorno botao-grande" target="_blank" rel="noopener">
                    @include('partials.icone', ['nome' => 'whatsapp'])
                    Falar no WhatsApp
                </a>
            </div>
            <ul class="selos-info">
                <li>@include('partials.icone', ['nome' => 'relogio', 'tamanho' => 16]) Pedidos com {{ config('loja.antecedencia_horas') }} h de antecedência</li>
                <li>@include('partials.icone', ['nome' => 'caminhao', 'tamanho' => 16]) Entrega ou retirada</li>
                <li>@include('partials.icone', ['nome' => 'calendario', 'tamanho' => 16]) Das {{ config('loja.hora_abertura') }} às {{ config('loja.hora_fechamento') }}</li>
            </ul>
        </div>
        <div class="hero-foto">
            <img src="/img/banner-bolo.jpg" alt="Confeiteira segurando um bolo decorado, cercado de cupcakes" width="600" height="400">
        </div>
    </section>

    <section id="como-pedir" aria-labelledby="titulo-como-pedir">
        <h2 id="titulo-como-pedir" class="visualmente-oculto">Como pedir</h2>
        <ol class="passos">
            <li class="passo">
                <span class="passo-numero" aria-hidden="true">1</span>
                <div>
                    <h2>Escolha e personalize</h2>
                    <p>Selecione massa, recheio e sabores direto no produto.</p>
                </div>
            </li>
            <li class="passo">
                <span class="passo-numero" aria-hidden="true">2</span>
                <div>
                    <h2>Escolha dia e horário</h2>
                    <p>Entrega no seu endereço ou retirada na loja.</p>
                </div>
            </li>
            <li class="passo">
                <span class="passo-numero" aria-hidden="true">3</span>
                <div>
                    <h2>Confirme pelo WhatsApp</h2>
                    <p>O pedido chega pronto, com itens, sabores e total.</p>
                </div>
            </li>
        </ol>
    </section>

    <section class="secao" id="cardapio" aria-labelledby="titulo-cardapio">
        <div class="cardapio-topo">
            <h2 id="titulo-cardapio">Cardápio</h2>
            <form action="{{ route('catalogo.index') }}#cardapio" method="GET" class="busca" role="search">
                @if($categoriaAtual)<input type="hidden" name="categoria" value="{{ $categoriaAtual }}">@endif
                @include('partials.icone', ['nome' => 'busca', 'tamanho' => 18])
                <label for="busca-produto" class="visualmente-oculto">Buscar produto</label>
                <input type="search" id="busca-produto" name="search" value="{{ $search }}" placeholder="Buscar bolo, kit, doce...">
                <button type="submit">Buscar</button>
            </form>
        </div>

        @if(session('error'))
            <div class="alerta alerta-erro" role="alert">{{ session('error') }}</div>
        @endif

        @if($categoriasMenu->count() > 1)
            <nav class="filtros" aria-label="Categorias">
                <a href="{{ route('catalogo.index', array_filter(['search' => $search])) }}#cardapio" class="chip" aria-current="{{ $categoriaAtual ? 'false' : 'true' }}">Todos</a>
                @foreach($categoriasMenu as $categoria)
                    <a href="{{ route('catalogo.index', array_filter(['categoria' => $categoria->id, 'search' => $search])) }}#cardapio" class="chip" aria-current="{{ $categoriaAtual === $categoria->id ? 'true' : 'false' }}">{{ $categoria->nome }}</a>
                @endforeach
            </nav>
        @endif

        @if($produtos->isEmpty())
            <div class="vazio">
                @if($search)
                    <p>Nenhum produto encontrado para “{{ $search }}”.</p>
                    <a href="{{ route('catalogo.index') }}#cardapio" class="botao botao-claro">Ver todos os produtos</a>
                @else
                    <p>Nenhum produto disponível no momento.</p>
                @endif
            </div>
        @else
            <div class="grade-produtos">
                @foreach($produtos as $produto)
                    @php($personalizavel = $produto->opcoes_count > 0)
                    <article class="card-produto">
                        <a href="{{ route('catalogo.show', $produto->id) }}" class="card-produto-foto" tabindex="-1" aria-hidden="true">
                            @if($url = imagem_produto($produto->imagem))
                                <img src="{{ $url }}" alt="" loading="lazy">
                            @else
                                <span class="foto-vazia">Sem foto</span>
                            @endif
                            @if($personalizavel)<span class="selo">Personalizável</span>@endif
                        </a>
                        <div class="card-produto-corpo">
                            <h3><a href="{{ route('catalogo.show', $produto->id) }}">{{ $produto->nome }}</a></h3>
                            @if($produto->descricao)
                                <p class="card-produto-descricao">{{ $produto->descricao }}</p>
                            @endif
                            <div class="card-produto-rodape">
                                <p class="preco-rotulo">
                                    @if($personalizavel)a partir de @endif
                                    <strong class="preco-valor">{{ real($produto->preco) }}</strong>
                                </p>
                                @if($personalizavel)
                                    <a href="{{ route('catalogo.show', $produto->id) }}" class="botao botao-primario botao-pequeno">Montar</a>
                                @else
                                    <form action="{{ route('catalogo.adicionarCarrinho') }}" method="POST" class="form-inline">
                                        @csrf
                                        <input type="hidden" name="produto_id" value="{{ $produto->id }}">
                                        <input type="hidden" name="quantidade" value="1">
                                        <button type="submit" class="botao botao-contorno botao-pequeno">Adicionar<span class="visualmente-oculto"> {{ $produto->nome }} ao carrinho</span></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="secao" id="sobre">
        <div class="faixa-sobre">
            <h2>Feito com paixão, para virar celebração</h2>
            <p>Nossa missão é transformar cada momento em uma celebração de sabores, com produtos frescos, receitas tradicionais e um atendimento acolhedor e personalizado.</p>
        </div>
    </section>
</div>
@endsection
