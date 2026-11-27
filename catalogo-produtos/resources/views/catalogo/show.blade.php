@extends('layouts.loja')

@section('titulo', $produto->nome)
@section('classe_main', 'com-barra-fixa')

@section('content')
    @include('catalogo._formulario-produto', [
        'acao' => route('catalogo.adicionarCarrinho'),
        'selecionadas' => [],
        'quantidade' => 1,
        'textoBotao' => 'Adicionar ao carrinho',
        'voltar' => route('catalogo.index').'#cardapio',
        'textoVoltar' => 'Continuar no cardápio',
    ])
@endsection
