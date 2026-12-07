@extends('layouts.painel')

@section('titulo', 'Histórico')

@section('content')
<div class="painel-cabecalho">
    <div>
        <p>Pedidos finalizados e cancelados</p>
        <h1>Histórico</h1>
    </div>
    <div class="painel-acoes">
        <form action="{{ route('pedidos.historico') }}" method="GET" class="busca" role="search">
            @include('partials.icone', ['nome' => 'busca', 'tamanho' => 18])
            <label for="busca-historico" class="visualmente-oculto">Buscar pedido</label>
            <input type="search" id="busca-historico" name="search" value="{{ request('search') }}" placeholder="Cliente, telefone ou nº">
            <button type="submit">Buscar</button>
        </form>
    </div>
</div>

<div class="tabela-cartao">
    <table class="tabela">
        <thead>
            <tr>
                <th scope="col">Nº</th>
                <th scope="col">Cliente</th>
                <th scope="col">Entrega</th>
                <th scope="col">Total</th>
                <th scope="col">Status</th>
                <th scope="col"><span class="visualmente-oculto">Ações</span></th>
            </tr>
        </thead>
        <tbody>
            @forelse($pedidos as $pedido)
                <tr>
                    <td>#{{ $pedido->id }}</td>
                    <td><strong>{{ $pedido->nome_cliente }}</strong><br><span class="texto-suave">{{ $pedido->numero_contato }}</span></td>
                    <td>{{ $pedido->data_entrega->format('d/m/Y H:i') }}<br><span class="texto-suave">{{ $pedido->tipo_entrega === 'entrega' ? 'Entrega' : 'Retirada' }}</span></td>
                    <td>{{ real($pedido->total) }}</td>
                    <td>
                        <span class="etiqueta {{ $pedido->status === \App\Enums\StatusPedido::Cancelado ? 'etiqueta-cancelado' : 'etiqueta-ok' }}">{{ $pedido->status->label() }}</span>
                    </td>
                    <td class="acoes-tabela">
                        <a href="{{ route('pedidos.imprimir', $pedido->id) }}" target="_blank" rel="noopener" class="botao-icone" aria-label="Imprimir pedido {{ $pedido->id }}">@include('partials.icone', ['nome' => 'imprimir', 'tamanho' => 18])</a>
                        <form action="{{ route('pedidos.ativar', $pedido->id) }}" method="POST" class="form-inline"
                              onsubmit="return confirm('Voltar o pedido #{{ $pedido->id }} para pendente?');">
                            @csrf @method('PATCH')
                            <button type="submit" class="botao botao-claro botao-pequeno">Reabrir</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="texto-suave" style="text-align: center; padding: 32px">Nenhum pedido no histórico{{ request('search') ? ' para essa busca' : '' }}.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
