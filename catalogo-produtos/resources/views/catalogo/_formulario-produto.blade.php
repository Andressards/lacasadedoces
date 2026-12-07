{{--
    Página de produto com escolha de opções. Usada ao adicionar (show) e ao editar um item do carrinho.
    Recebe: $produto, $acao, $selecionadas ([opcaoId => [configIds]]), $quantidade, $textoBotao, $voltar, $textoVoltar, $titulo
--}}
@php
    $selecionadas = old('opcoes', $selecionadas ?? []);
    $marcado = fn ($opcaoId, $configId) => in_array($configId, array_map('intval', (array) ($selecionadas[$opcaoId] ?? [])), true);
    $escolhiveis = $produto->opcoes->where('tipo', '!=', 'quantidade_fixa');
@endphp

<div class="loja-container loja-main-estreita">
    <ol class="trilha" aria-label="Caminho">
        <li><a href="{{ route('catalogo.index') }}#cardapio">Cardápio</a></li>
        @if($produto->categoria)
            <li><a href="{{ route('catalogo.index', ['categoria' => $produto->categoria_id]) }}#cardapio">{{ $produto->categoria->nome }}</a></li>
        @endif
        <li aria-current="page">{{ $produto->nome }}</li>
    </ol>

    @if($errors->any())
        <div class="alerta alerta-erro" role="alert">
            <ul>@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
        </div>
    @endif

    <form id="form-produto" action="{{ $acao }}" method="POST" class="produto-layout" data-form-produto data-preco="{{ $produto->preco }}">
        @csrf
        <input type="hidden" name="produto_id" value="{{ $produto->id }}">
        @if(!empty($origem))<input type="hidden" name="de" value="{{ $origem }}">@endif

        <div class="produto-principal">
            <div class="produto-foto">
                @if($url = imagem_produto($produto->imagem))
                    <img src="{{ $url }}" alt="{{ $produto->nome }}">
                @else
                    <span class="foto-vazia">Sem foto</span>
                @endif
            </div>

            <div>
                @if($produto->categoria)<p class="sobretitulo">{{ $produto->categoria->nome }}</p>@endif
                <h1 class="produto-titulo">{{ $titulo ?? $produto->nome }}</h1>
                @if($produto->descricao)<p class="produto-descricao">{{ $produto->descricao }}</p>@endif
            </div>

            @foreach($produto->opcoes as $opcao)
                @php($erroOpcao = $errors->first('opcoes.'.$opcao->id))
                @if($opcao->tipo === 'quantidade_fixa')
                    <section class="bloco-opcao">
                        <div class="bloco-opcao-cabecalho">
                            <h2>{{ $opcao->nome }}</h2>
                            <span class="regra-opcao">Incluso</span>
                        </div>
                        <ul class="lista-inclui">
                            @foreach($opcao->configuracoes as $config)
                                <li>{{ $config->valor }}@if($config->descricao) · {{ $config->descricao }}@endif</li>
                            @endforeach
                        </ul>
                    </section>
                @else
                    @php($multipla = $opcao->tipo === 'selecao_multipla')
                    <fieldset class="bloco-opcao @if($erroOpcao) bloco-opcao-erro @endif"
                              data-opcao="{{ $multipla ? 'multipla' : 'unica' }}"
                              data-opcao-id="{{ $opcao->id }}"
                              data-nome="{{ $opcao->nome }}"
                              data-obrigatorio="{{ $opcao->obrigatorio ? 1 : 0 }}"
                              data-min="{{ $multipla ? (int) $opcao->quantidade_minima : 0 }}"
                              data-max="{{ $multipla ? (int) $opcao->quantidade_maxima : 1 }}">
                        <div class="bloco-opcao-cabecalho">
                            <legend>{{ $opcao->nome }}</legend>
                            @if($multipla && $opcao->quantidade_maxima)
                                <span class="contador" data-contador aria-live="polite">0 de {{ $opcao->quantidade_maxima }} escolhidos</span>
                            @else
                                <span class="regra-opcao">{{ $opcao->obrigatorio ? 'Obrigatório' : 'Opcional' }} · escolha 1</span>
                            @endif
                        </div>
                        @if($multipla && $opcao->quantidade_minima && $opcao->quantidade_minima != $opcao->quantidade_maxima)
                            <p class="ajuda">Escolha de {{ $opcao->quantidade_minima }} a {{ $opcao->quantidade_maxima }} sabores.</p>
                        @endif
                        <p class="erro-opcao" role="alert">{{ $erroOpcao }}</p>
                        <div class="pilulas">
                            @foreach($opcao->configuracoes as $config)
                                <label class="pilula">
                                    <input type="{{ $multipla ? 'checkbox' : 'radio' }}"
                                           name="opcoes[{{ $opcao->id }}]{{ $multipla ? '[]' : '' }}"
                                           value="{{ $config->id }}"
                                           data-preco-adicional="{{ $config->preco_adicional }}"
                                           data-valor="{{ $config->valor }}"
                                           @checked($marcado($opcao->id, $config->id))>
                                    <span>
                                        {{ $config->valor }}
                                        @if($config->preco_adicional > 0)<small>+{{ real($config->preco_adicional) }}</small>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
            @endforeach
        </div>

        <aside class="resumo-lateral" aria-label="Resumo do item">
            <h2>Seu pedido</h2>
            @if($escolhiveis->isNotEmpty())
                <dl class="resumo-lista">
                    @foreach($escolhiveis as $opcao)
                        <div><dt>{{ nome_curto_opcao($opcao->nome) }}</dt><dd data-resumo-opcao="{{ $opcao->id }}">—</dd></div>
                    @endforeach
                </dl>
                <hr class="separador">
            @endif
            <div class="linha-total">
                <span id="rotulo-qtd" class="texto-suave">Quantidade</span>
                <div class="seletor-qtd" role="group" aria-labelledby="rotulo-qtd" data-seletor-qtd>
                    <button type="button" data-menos aria-label="Diminuir quantidade">−</button>
                    <input type="number" name="quantidade" value="{{ old('quantidade', $quantidade ?? 1) }}" min="1" max="100" inputmode="numeric" aria-label="Quantidade">
                    <button type="button" data-mais aria-label="Aumentar quantidade">+</button>
                </div>
            </div>
            <div class="linha-total">
                <span class="texto-suave">Total</span>
                <strong data-total="form-produto">{{ real($produto->preco) }}</strong>
            </div>
            <p class="alerta alerta-aviso" data-aviso-falta="form-produto" role="status" hidden></p>
            <button type="submit" class="botao botao-primario botao-grande botao-bloco botao-adicionar" data-botao-produto="form-produto">{{ $textoBotao }}</button>
            <a href="{{ $voltar }}" class="botao botao-claro botao-bloco">{{ $textoVoltar }}</a>
        </aside>
    </form>
</div>

<div class="barra-fixa" aria-label="Total e adicionar">
    <div class="barra-fixa-total">
        <small>Total</small>
        <strong data-total="form-produto">{{ real($produto->preco) }}</strong>
    </div>
    <button type="submit" form="form-produto" class="botao botao-primario" data-botao-produto="form-produto">{{ $textoBotao }}</button>
</div>
