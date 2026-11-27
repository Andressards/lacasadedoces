@extends('layouts.main')

@section('content')
    <div class="list-container">
        <h1 class="grid-tipo-entrada-title-container">Gerenciamento de Pedidos</h1>
        <div class="btn-container">
            <a href="{{ route('pedido.criar') }}" class="btn btn-primary">Novo</a>
        </div>

        <div class="filtro-container">
            <form action="{{ route('pedidos.gerenciar') }}" method="GET" class="form-busca">
                <input type="text" name="search" placeholder="Buscar cliente..." value="{{ request('search') }}">
                <button type="submit" class="btn btn-secondary">Buscar</button>
            </form>
        </div>


        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Data de registro</th>
                    <th>Data de entrega</th>
                    <th>Status</th>
                    <th>Concluir</th>
                    <th>Cancelar</th>
                    <th>Editar</th>
                    <th>Imprimir</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pedidos as $pedido)
                    <tr>
                        <td>{{ $pedido->id }}</td>
                        <td>{{ $pedido->nome_cliente }}</td>
                        <td>{{ \Carbon\Carbon::parse($pedido->created_at)->format('d/m/Y H:i' ) }}</td>
                        <td>{{ \Carbon\Carbon::parse($pedido->data_entrega)->format('d/m/Y H:i' ) }}</td>
                        <td>{{ $pedido->status->label() }}</td>
                        <td>
                            <form action="{{ route('pedidos.cancelar', $pedido->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Tem certeza que deseja cancelar este pedido?');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-danger">Cancelar</button>
                            </form>
                        </td>
                        <td>
                            <form action="{{ route('pedidos.finalizar', $pedido->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Tem certeza que deseja finalizar este pedido?');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success">Finalizar</button>
                            </form>
                        </td>
                        <td>
                            <a href="{{ route('pedidos.edit', $pedido->id) }}" class="btn btn-warning">Editar</a>
                        </td>
                        <td>
                            <a href="{{ route('pedidos.imprimir', $pedido->id) }}" target="_blank" class="btn btn-info">Imprimir</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
