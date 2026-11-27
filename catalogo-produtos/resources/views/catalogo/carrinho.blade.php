@extends('layouts.loja')

@section('titulo', 'Carrinho')
@section('classe_main', empty($itensCarrinho) ? '' : 'com-barra-fixa')

@section('content')
@php($totalCarrinho = collect($itensCarrinho)->sum('preco_total'))
<div class="loja-container loja-main-estreita">
    <h1 class="pagina-titulo">Seu carrinho</h1>

    @if(session('success'))
        <div class="alerta alerta-sucesso" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alerta alerta-erro" role="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alerta alerta-erro" role="alert">{{ $errors->first() }}</div>
    @endif

    @if(empty($itensCarrinho))
        <div class="vazio">
            <p>Seu carrinho está vazio.</p>
            <a href="{{ route('catalogo.index') }}#cardapio" class="botao botao-primario">Ver o cardápio</a>
        </div>
    @else
        <div class="layout-duas-colunas">
            <div class="coluna-principal">
                <ul class="lista-carrinho">
                    @foreach($itensCarrinho as $chave => $item)
                        <li class="item-carrinho">
                            <div class="item-carrinho-foto">
                                @if($url = imagem_produto($item['imagem'] ?? null))<img src="{{ $url }}" alt="">@endif
                            </div>
                            <div class="item-carrinho-corpo">
                                <div class="item-carrinho-topo">
                                    <h2>{{ $item['nome'] }}</h2>
                                    <span class="item-carrinho-preco">{{ real($item['preco_total']) }}</span>
                                </div>
                                <p class="item-carrinho-resumo">
                                    @include('catalogo._resumo-item', ['item' => $item])
                                    @if(count($item['resumo'] ?? []) && $item['quantidade'] > 1) · @endif
                                    @if($item['quantidade'] > 1){{ real($item['preco'] + $item['preco_adicional']) }} cada @endif
                                </p>
                                <div class="item-carrinho-acoes">
                                    <form action="{{ route('carrinho.atualizar', $chave) }}" method="POST" class="form-inline" data-auto-envio>
                                        @csrf
                                        <div class="seletor-qtd" role="group" aria-label="Quantidade de {{ $item['nome'] }}" data-seletor-qtd>
                                            <button type="button" data-menos aria-label="Diminuir quantidade">−</button>
                                            <input type="number" name="quantidade" value="{{ $item['quantidade'] }}" min="1" max="100" inputmode="numeric" aria-label="Quantidade">
                                            <button type="button" data-mais aria-label="Aumentar quantidade">+</button>
                                        </div>
                                        <button type="submit" class="link-acao">Atualizar</button>
                                    </form>
                                    @if(!empty($item['opcoes']))
                                        <a href="{{ route('carrinho.editarConfiguracao', $chave) }}" class="link-acao">Editar escolhas</a>
                                    @endif
                                    <form action="{{ route('carrinho.remover', $chave) }}" method="POST" class="form-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="link-acao link-acao-perigo">Remover<span class="visualmente-oculto"> {{ $item['nome'] }}</span></button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('catalogo.index') }}#cardapio" class="link-acao">← Continuar comprando</a>
            </div>

            <aside class="resumo-pedido" aria-label="Resumo do carrinho">
                <h2>Resumo</h2>
                <dl class="resumo-lista">
                    <div><dt>Subtotal</dt><dd>{{ real($totalCarrinho) }}</dd></div>
                    <div><dt>Entrega</dt><dd>Calculada no próximo passo</dd></div>
                </dl>
                <hr class="separador">
                <div class="linha-total"><span>Total</span><strong>{{ real($totalCarrinho) }}</strong></div>
                <a href="{{ route('pedido.formulario') }}" class="botao botao-primario botao-grande botao-bloco botao-enviar">Finalizar pedido</a>
            </aside>
        </div>

        <div class="barra-fixa">
            <div class="barra-fixa-total"><small>Total</small><strong>{{ real($totalCarrinho) }}</strong></div>
            <a href="{{ route('pedido.formulario') }}" class="botao botao-primario">Finalizar pedido</a>
        </div>
    @endif
</div>
@endsection
