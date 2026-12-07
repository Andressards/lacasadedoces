@extends('layouts.painel')

@section('titulo', 'Produtos')

@section('content')
@php($visiveis = $produtos->where('ativo', true)->count())
<div class="painel-cabecalho">
    <div>
        <p>{{ $visiveis }} de {{ $produtos->count() }} {{ $produtos->count() === 1 ? 'produto visível' : 'produtos visíveis' }} no catálogo</p>
        <h1>Produtos</h1>
    </div>
    <div class="painel-acoes">
        <form action="{{ route('produtos.index') }}" method="GET" class="busca" role="search">
            @include('partials.icone', ['nome' => 'busca', 'tamanho' => 18])
            <label for="busca-produto" class="visualmente-oculto">Buscar produto</label>
            <input type="search" id="busca-produto" name="search" value="{{ request('search') }}" placeholder="Buscar produto">
            <button type="submit">Buscar</button>
        </form>
        <a href="{{ route('produtos.produtos_create') }}" class="botao botao-primario" style="min-height: 44px; border-radius: 12px">
            @include('partials.icone', ['nome' => 'mais', 'tamanho' => 18]) Novo produto
        </a>
    </div>
</div>

<div class="tabela-cartao">
    <table class="tabela">
        <thead>
            <tr>
                <th scope="col">Produto</th>
                <th scope="col">Categoria</th>
                <th scope="col">Preço</th>
                <th scope="col">Opções</th>
                <th scope="col">No catálogo</th>
                <th scope="col"><span class="visualmente-oculto">Ações</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse($produtos as $produto)
                <tr @class(['linha-inativa' => ! $produto->ativo])>
                    <td>
                        <div class="miniatura">
                            @if($url = imagem_produto($produto->imagem))
                                <img src="{{ $url }}" alt="">
                            @else
                                <span class="miniatura-vazia"></span>
                            @endif
                            {{ $produto->nome }}
                        </div>
                    </td>
                    <td class="texto-suave">{{ $produto->categoria->nome ?? 'Sem categoria' }}</td>
                    <td>{{ real($produto->preco) }}</td>
                    <td>
                        <a href="{{ route('produtos.configuracoes.create', $produto->id) }}" class="texto-suave">
                            {{ $produto->opcoes_count ? $produto->opcoes_count.' '.($produto->opcoes_count === 1 ? 'opção' : 'opções') : 'Adicionar' }}
                        </a>
                    </td>
                    <td>
                        <form action="{{ route('produtos.toggleStatus', $produto->id) }}" method="POST" class="form-inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="interruptor" role="switch" aria-checked="{{ $produto->ativo ? 'true' : 'false' }}" aria-label="Mostrar {{ $produto->nome }} no catálogo">
                                <span class="interruptor-trilho" aria-hidden="true"></span>
                                {{ $produto->ativo ? 'Visível' : 'Oculto' }}
                            </button>
                        </form>
                    </td>
                    <td class="acoes-tabela">
                        <a href="{{ route('produtos.edit', $produto->id) }}" class="botao botao-claro botao-pequeno">Editar</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="texto-suave" style="text-align: center; padding: 32px">Nenhum produto encontrado.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
