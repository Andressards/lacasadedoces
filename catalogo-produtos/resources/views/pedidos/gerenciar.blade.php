@extends('layouts.painel')

@section('titulo', 'Pedidos')

@section('content')
@php
    $busca = request('search');
    $tituloColunas = [
        'pendente' => ['Pendentes', 'ponto-pendente', 'Nenhum pedido aguardando.'],
        'andamento' => ['Em preparo', 'ponto-andamento', 'Nenhum pedido em preparo.'],
        'finalizados' => ['Finalizados hoje', 'ponto-finalizado', 'Nenhum pedido finalizado hoje.'],
    ];
@endphp

<div class="painel-cabecalho">
    <div>
        <p>{{ ucfirst(now()->translatedFormat('l, d \d\e F')) }}</p>
        <h1>Pedidos</h1>
    </div>
    <div class="painel-acoes">
        <form action="{{ route('pedidos.gerenciar') }}" method="GET" class="busca" role="search">
            <input type="hidden" name="periodo" value="{{ $periodo }}">
            @include('partials.icone', ['nome' => 'busca', 'tamanho' => 18])
            <label for="busca-pedido" class="visualmente-oculto">Buscar pedido</label>
            <input type="search" id="busca-pedido" name="search" value="{{ $busca }}" placeholder="Cliente, telefone ou nº">
            <button type="submit">Buscar</button>
        </form>
        <a href="{{ route('pedido.criar') }}" class="botao botao-primario" style="min-height: 44px; border-radius: 12px">
            @include('partials.icone', ['nome' => 'mais', 'tamanho' => 18]) Novo pedido
        </a>
    </div>
</div>

<nav class="chips-periodo" aria-label="Período de entrega">
    @foreach($periodos as $chave => $rotulo)
        <a href="{{ route('pedidos.gerenciar', array_filter(['periodo' => $chave, 'search' => $busca])) }}" class="chip" aria-current="{{ $periodo === $chave ? 'true' : 'false' }}">{{ $rotulo }}</a>
    @endforeach
    @if($busca)
        <a href="{{ route('pedidos.gerenciar', ['periodo' => $periodo]) }}" class="chip">Limpar busca “{{ $busca }}”</a>
    @endif
</nav>

<div class="quadro">
    @foreach($tituloColunas as $coluna => [$titulo, $ponto, $vazio])
        <section class="coluna" aria-labelledby="coluna-{{ $coluna }}">
            <h2 id="coluna-{{ $coluna }}"><span class="ponto {{ $ponto }}" aria-hidden="true"></span>{{ $titulo }} <span class="qtd">{{ $colunas[$coluna]->count() }}</span></h2>
            @forelse($colunas[$coluna] as $pedido)
                @include('pedidos._cartao', ['pedido' => $pedido, 'coluna' => $coluna])
            @empty
                <p class="coluna-vazia">{{ $vazio }}</p>
            @endforelse
            @if($coluna === 'finalizados')
                <p class="coluna-vazia">Pedidos cancelados e antigos ficam no <a href="{{ route('pedidos.historico') }}">Histórico</a>.</p>
            @endif
        </section>
    @endforeach
</div>
@endsection
