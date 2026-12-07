@extends('layouts.loja')

@section('titulo', 'Finalizar pedido')
@section('classe_main', 'com-barra-fixa')

@section('content')
@php
    $tipoEntrega = old('tipo_entrega', 'retirada');
    $passouDoHorario = now()->addHours($antecedencia)->format('H:i') > config('loja.hora_fechamento');
    $dataEscolhida = old('data', ($passouDoHorario ? today()->addDay() : today())->toDateString());
    $horarioEscolhido = old('horario');
@endphp
<div class="loja-container loja-main-estreita">
    <div class="cardapio-topo">
        <h1 class="pagina-titulo" style="margin: 0">Finalizar pedido</h1>
        <ol class="etapas" aria-label="Etapas">
            <li>1 · Carrinho</li>
            <li aria-current="step">2 · Dados e entrega</li>
            <li>3 · WhatsApp</li>
        </ol>
    </div>

    @if(session('success'))
        <div class="alerta alerta-sucesso" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alerta alerta-erro" role="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alerta alerta-erro" role="alert">
            <strong>Confira os campos abaixo:</strong>
            <ul>@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="layout-duas-colunas">
        <form id="form-checkout" action="{{ route('pedido.salvar') }}" method="POST" enctype="multipart/form-data" class="coluna-principal" data-checkout>
            @csrf

            <fieldset class="cartao-form">
                <legend>Seus dados</legend>
                <div class="grade-campos">
                    <label class="campo @error('nome_cliente') campo-invalido @enderror">Nome
                        <input type="text" name="nome_cliente" value="{{ old('nome_cliente') }}" autocomplete="name" placeholder="Como devemos te chamar" required>
                        @error('nome_cliente')<span class="erro-campo">{{ $message }}</span>@enderror
                    </label>
                    <label class="campo @error('telefone') campo-invalido @enderror">WhatsApp
                        <input type="tel" name="telefone" value="{{ old('telefone') }}" autocomplete="tel" inputmode="tel" placeholder="(62) 90000-0000" maxlength="15" oninput="mascaraTelefone(this)" required>
                        @error('telefone')<span class="erro-campo">{{ $message }}</span>@enderror
                    </label>
                </div>
            </fieldset>

            <fieldset class="cartao-form">
                <legend>Como você quer receber?</legend>
                <div class="escolha-entrega">
                    <label class="cartao-radio">
                        <input type="radio" name="tipo_entrega" value="retirada" @checked($tipoEntrega === 'retirada')>
                        <span><strong>Retirar na loja</strong><small>Sem custo</small></span>
                    </label>
                    <label class="cartao-radio">
                        <input type="radio" name="tipo_entrega" value="entrega" @checked($tipoEntrega === 'entrega')>
                        <span><strong>Entrega</strong><small>Taxa a combinar pelo WhatsApp</small></span>
                    </label>
                </div>

                <div id="endereco" class="grade-campos" @if($tipoEntrega !== 'entrega') hidden @endif>
                    <label class="campo @error('cep') campo-invalido @enderror">CEP
                        <input type="text" id="cep" name="cep" value="{{ old('cep') }}" inputmode="numeric" autocomplete="postal-code" placeholder="00000-000" maxlength="9">
                        <span class="status-cep" id="status-cep" aria-live="polite">@error('cep'){{ $message }}@else Preenchemos rua e bairro pelo CEP.@enderror</span>
                    </label>
                    <label class="campo ocupa-2 @error('rua') campo-invalido @enderror">Rua
                        <input type="text" id="rua" name="rua" value="{{ old('rua') }}" autocomplete="address-line1">
                        @error('rua')<span class="erro-campo">{{ $message }}</span>@enderror
                    </label>
                    <label class="campo @error('numero') campo-invalido @enderror">Número
                        <input type="text" id="numero" name="numero" value="{{ old('numero') }}" maxlength="10">
                        @error('numero')<span class="erro-campo">{{ $message }}</span>@enderror
                    </label>
                    <label class="campo @error('bairro') campo-invalido @enderror">Bairro
                        <input type="text" id="bairro" name="bairro" value="{{ old('bairro') }}">
                        @error('bairro')<span class="erro-campo">{{ $message }}</span>@enderror
                    </label>
                    <label class="campo"><span>Quadra <span class="opcional">(opcional)</span></span>
                        <input type="text" name="quadra" value="{{ old('quadra') }}" maxlength="20">
                    </label>
                    <label class="campo"><span>Lote <span class="opcional">(opcional)</span></span>
                        <input type="text" name="lote" value="{{ old('lote') }}" maxlength="20">
                    </label>
                </div>
            </fieldset>

            <fieldset class="cartao-form">
                <legend>Dia e horário</legend>
                <label class="campo @error('data_entrega') campo-invalido @enderror" style="max-width: 280px">Data
                    <input type="date" id="data" name="data" value="{{ $dataEscolhida }}" min="{{ today()->toDateString() }}" required>
                </label>
                <div class="campo">
                    <span id="rotulo-horario">Horário</span>
                    <div class="horarios" role="radiogroup" aria-labelledby="rotulo-horario" data-horarios data-antecedencia="{{ $antecedencia }}">
                        @foreach($horarios as $horario)
                            <label class="pilula">
                                <input type="radio" name="horario" value="{{ $horario }}" @checked($horarioEscolhido === $horario) required>
                                <span>{{ $horario }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('data_entrega')<span class="erro-campo">{{ $message }}</span>@enderror
                    <p class="ajuda">Horários com menos de {{ $antecedencia }} h de antecedência ficam indisponíveis.</p>
                </div>
            </fieldset>

            <fieldset class="cartao-form">
                <legend>Detalhes <span class="opcional texto-suave" style="font-weight: 400">(opcional)</span></legend>
                <label class="campo">Observação
                    <textarea name="observacao" rows="3" maxlength="2000" placeholder="Ex.: escrever “Feliz aniversário” no bolo">{{ old('observacao') }}</textarea>
                </label>
                <label class="envio-foto">
                    <span class="envio-foto-icone">@include('partials.icone', ['nome' => 'foto', 'tamanho' => 22])</span>
                    <span>
                        <strong>Foto de inspiração</strong>
                        <small id="nome-foto">Envie uma imagem do bolo que você imaginou (até 5 MB)</small>
                    </span>
                    <input type="file" id="foto_inspiracao" name="foto_inspiracao" accept="image/*" aria-describedby="nome-foto">
                </label>
                @error('foto_inspiracao')<p class="erro-opcao">{{ $message }}</p>@enderror
            </fieldset>
        </form>

        <aside class="resumo-pedido" aria-label="Resumo do pedido">
            <h2>Seu pedido</h2>
            <ul class="resumo-itens">
                @foreach($itensCarrinho as $chave => $item)
                    <li class="resumo-item">
                        <div class="resumo-item-foto">
                            @if($url = imagem_produto($item['imagem'] ?? null))<img src="{{ $url }}" alt="">@endif
                        </div>
                        <div class="resumo-item-corpo">
                            <div class="resumo-item-linha"><span>{{ $item['quantidade'] }}× {{ $item['nome'] }}</span><span>{{ real($item['preco_total']) }}</span></div>
                            @if(!empty($item['resumo']))<p>@include('catalogo._resumo-item', ['item' => $item])</p>@endif
                            @if(!empty($item['opcoes']))
                                <a href="{{ route('carrinho.editarConfiguracao', ['id' => $chave, 'de' => 'checkout']) }}" style="font-size: 13px; font-weight: 500">Editar escolhas</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <hr class="separador">
            <dl class="resumo-lista">
                <div><dt>Subtotal</dt><dd>{{ real($totalCarrinho) }}</dd></div>
                <div><dt>Entrega</dt><dd data-taxa-entrega>{{ $tipoEntrega === 'entrega' ? 'A combinar' : 'Grátis (retirada)' }}</dd></div>
            </dl>
            <div class="linha-total"><span>Total</span><strong>{{ real($totalCarrinho) }}</strong></div>
            <button type="submit" form="form-checkout" class="botao botao-primario botao-grande botao-bloco botao-enviar">
                @include('partials.icone', ['nome' => 'whatsapp'])
                Enviar pedido pelo WhatsApp
            </button>
            <p class="nota-centro">A loja confirma valores e disponibilidade pela conversa.</p>
        </aside>
    </div>
</div>

<div class="barra-fixa">
    <div class="barra-fixa-total"><small>Total</small><strong>{{ real($totalCarrinho) }}</strong></div>
    <button type="submit" form="form-checkout" class="botao botao-primario">
        @include('partials.icone', ['nome' => 'whatsapp'])
        Enviar pedido
    </button>
</div>
@endsection
