{{-- Cartão de um pedido no quadro do painel. Recebe $pedido e $coluna (pendente|andamento|finalizados) --}}
@php
    $data = $pedido->data_entrega;
    $dia = $data->isToday() ? null : ($data->isTomorrow() ? 'amanhã' : $data->format('d/m'));
    $entrega = $pedido->tipo_entrega === 'entrega';
    $filtros = request()->only('periodo', 'search');
@endphp

@if($coluna === 'finalizados')
    <article class="cartao-pedido cartao-pedido-finalizado">
        <div class="cartao-pedido-topo">
            <span class="cartao-pedido-hora">{{ $data->format('H:i') }}@if($dia)<small>{{ $dia }}</small>@endif</span>
            <span class="etiqueta etiqueta-ok">Finalizado</span>
        </div>
        <p class="cartao-pedido-cliente">{{ $pedido->nome_cliente }} <span>#{{ $pedido->id }}</span></p>
        <p class="cartao-pedido-contato">{{ $pedido->itens->map(fn ($i) => $i->quantidade.'× '.($i->produto->nome ?? 'Produto'))->implode(', ') }} · {{ real($pedido->total) }}</p>
    </article>
@else
    <article class="cartao-pedido">
        <div class="cartao-pedido-topo">
            <span class="cartao-pedido-hora">{{ $data->format('H:i') }}@if($dia)<small>{{ $dia }}</small>@endif</span>
            @if($entrega)
                <span class="etiqueta etiqueta-entrega">Entrega{{ $pedido->bairro ? ' · '.$pedido->bairro : '' }}</span>
            @else
                <span class="etiqueta">Retirada</span>
            @endif
        </div>
        <div>
            <p class="cartao-pedido-cliente">{{ $pedido->nome_cliente }} <span>#{{ $pedido->id }}</span></p>
            @if($pedido->numero_contato)
                <p class="cartao-pedido-contato">
                    <a href="https://wa.me/55{{ preg_replace('/\D/', '', $pedido->numero_contato) }}" target="_blank" rel="noopener">{{ $pedido->numero_contato }}</a>
                </p>
            @endif
        </div>
        <ul class="cartao-pedido-itens">
            @foreach($pedido->itens as $item)
                <li>
                    <strong>{{ $item->quantidade }}× {{ $item->produto->nome ?? 'Produto removido' }}</strong>
                    @if($item->configuracoes->isNotEmpty())
                        <span>{{ $item->configuracoes->map(fn ($c) => $c->produtoConfiguracao?->valor)->filter()->implode(' · ') }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        @if($pedido->observacao)
            <p class="cartao-pedido-obs">Obs.: {{ $pedido->observacao }}</p>
        @endif
        @if($pedido->foto_inspiracao)
            <a class="indicador" href="{{ $pedido->foto_inspiracao }}" target="_blank" rel="noopener">
                @include('partials.icone', ['nome' => 'foto', 'tamanho' => 16]) Ver foto de inspiração
            </a>
        @endif
        <div class="cartao-pedido-rodape">
            <strong>{{ real($pedido->total) }}</strong>
            <div class="acoes">
                <a href="{{ route('pedidos.imprimir', $pedido->id) }}" target="_blank" rel="noopener" class="botao-icone" aria-label="Imprimir comanda do pedido {{ $pedido->id }}">@include('partials.icone', ['nome' => 'imprimir', 'tamanho' => 18])</a>
                <a href="{{ route('pedidos.edit', $pedido->id) }}" class="botao-icone" aria-label="Editar pedido {{ $pedido->id }}">@include('partials.icone', ['nome' => 'editar', 'tamanho' => 18])</a>
                @if($coluna === 'pendente')
                    <form action="{{ route('pedidos.iniciar', ['id' => $pedido->id] + $filtros) }}" method="POST" class="form-inline">
                        @csrf @method('PATCH')
                        <button type="submit" class="botao botao-escuro botao-pequeno">Iniciar preparo</button>
                    </form>
                @else
                    <form action="{{ route('pedidos.finalizar', $pedido->id) }}" method="POST" class="form-inline"
                          onsubmit="return confirm('Marcar o pedido #{{ $pedido->id }} como finalizado?');">
                        @csrf @method('PATCH')
                        <button type="submit" class="botao botao-verde botao-pequeno">Finalizar</button>
                    </form>
                @endif
            </div>
        </div>
        <form action="{{ route('pedidos.cancelar', $pedido->id) }}" method="POST" class="form-inline"
              onsubmit="return confirm('Cancelar o pedido #{{ $pedido->id }} de {{ addslashes($pedido->nome_cliente) }}?');">
            @csrf @method('PATCH')
            <button type="submit" class="link-acao link-acao-perigo" style="padding: 0; font-size: 13px">Cancelar pedido</button>
        </form>
    </article>
@endif
