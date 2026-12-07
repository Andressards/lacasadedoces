@extends('layouts.loja')

@section('titulo', 'Editar '.$produto->nome)
@section('classe_main', 'com-barra-fixa')

@section('content')
    @include('catalogo._formulario-produto', [
        'acao' => route('carrinho.atualizarConfiguracao', $id),
        'selecionadas' => $item['opcoes'] ?? [],
        'quantidade' => $item['quantidade'],
        'titulo' => 'Editar escolhas: '.$produto->nome,
        'textoBotao' => 'Salvar escolhas',
        'origem' => request('de') === 'checkout' ? 'checkout' : null,
        'voltar' => request('de') === 'checkout' ? route('pedido.formulario') : route('catalogo.carrinho'),
        'textoVoltar' => request('de') === 'checkout' ? 'Voltar ao pedido' : 'Voltar ao carrinho',
    ])
@endsection
