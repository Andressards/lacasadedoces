<?php

namespace App\Http\Controllers;

use App\Enums\StatusPedido;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\PedidoItemConfiguracao;
use App\Models\Produtos;
use App\Services\Carrinho;
use App\Services\OpcoesProduto;
use Closure;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PedidoController extends Controller
{
    private const REGRA_FOTO = 'nullable|image|max:5120';

    private const REGRA_CEP = 'regex:/^\d{5}-?\d{3}$/';

    public function __construct(
        private Carrinho $carrinho,
        private OpcoesProduto $opcoesProduto,
    ) {
    }

    // ---------------------------------------------------------------------
    // Checkout do cliente
    // ---------------------------------------------------------------------

    public function formularioPedido()
    {
        $resultado = $this->carrinho->recalcular();
        $itensCarrinho = $resultado['itens'];

        if (empty($itensCarrinho)) {
            return redirect()->route('catalogo.carrinho')
                ->with('error', Carrinho::mensagemRemovidos($resultado['removidos']) ?? 'Seu carrinho está vazio.');
        }

        if ($aviso = Carrinho::mensagemRemovidos($resultado['removidos'])) {
            session()->now('error', $aviso);
        }

        $totalCarrinho = $this->carrinho->total($itensCarrinho);
        $horarios = $this->horariosDisponiveis();
        $antecedencia = config('loja.antecedencia_horas');

        return view('pedidos.finalizar', compact('itensCarrinho', 'totalCarrinho', 'horarios', 'antecedencia'));
    }

    public function salvarPedido(Request $request)
    {
        // O checkout envia dia e horário separados (horários em botões)
        if (! $request->filled('data_entrega') && $request->filled(['data', 'horario'])) {
            $request->merge(['data_entrega' => $request->input('data').' '.$request->input('horario')]);
        }

        $request->validate([
            'nome_cliente' => 'required|string|max:255',
            'telefone' => 'required|string|max:20',
            'tipo_entrega' => 'required|in:entrega,retirada',
            'data_entrega' => ['required', 'date', $this->regraHorarioDeEntrega()],
            'observacao' => 'nullable|string|max:2000',
            'foto_inspiracao' => self::REGRA_FOTO,
            ...$this->regrasEndereco($request, obrigatorio: true),
        ]);

        // Preços e disponibilidade sempre conferidos no banco, nunca na sessão
        $resultado = $this->carrinho->recalcular();
        if ($resultado['removidos']) {
            return redirect()->route('catalogo.carrinho')->with('error', Carrinho::mensagemRemovidos($resultado['removidos']));
        }
        if (empty($resultado['itens'])) {
            return redirect()->route('catalogo.carrinho')->with('error', 'Seu carrinho está vazio.');
        }

        $foto = $this->enviarFoto($request->file('foto_inspiracao'));

        try {
            $pedido = DB::transaction(function () use ($request, $resultado, $foto) {
                $pedido = Pedido::create([
                    'nome_cliente' => $request->nome_cliente,
                    'numero_contato' => $request->telefone,
                    'tipo_entrega' => $request->tipo_entrega,
                    'data_entrega' => $request->data_entrega,
                    'observacao' => $request->observacao,
                    ...$this->dadosEndereco($request),
                    'status' => StatusPedido::Pendente,
                    'foto_inspiracao' => $foto['url'] ?? null,
                    'itens_pedido' => [],
                ]);

                foreach ($resultado['itens'] as $item) {
                    $produto = Produtos::findOrFail($item['id']);
                    $processado = $this->opcoesProduto->processar($produto, $item['opcoes'] ?? []);
                    $this->gravarItem($pedido, $produto, (int) $item['quantidade'], $processado);
                }

                $pedido->recalcularResumo();

                return $pedido;
            });
        } catch (Throwable $e) {
            $this->removerFoto($foto);
            throw $e;
        }

        $this->carrinho->limpar();

        $numero = preg_replace('/\D/', '', (string) config('loja.whatsapp'));

        return redirect()->away("https://wa.me/{$numero}?text=".rawurlencode($this->mensagemWhatsApp($pedido)));
    }

    // ---------------------------------------------------------------------
    // Painel: listagens e status
    // ---------------------------------------------------------------------

    public function gerenciar(Request $request)
    {
        $periodos = ['todos' => 'Todos em aberto', 'hoje' => 'Hoje', 'amanha' => 'Amanhã', 'semana' => 'Próximos 7 dias'];
        $periodo = array_key_exists($request->input('periodo'), $periodos) ? $request->input('periodo') : 'todos';

        $comItens = fn ($q) => $q->with('itens.produto', 'itens.configuracoes.produtoConfiguracao');

        $emAberto = $this->buscar($request)
            ->tap($comItens)
            ->whereIn('status', StatusPedido::emAberto())
            ->when($periodo === 'hoje', fn ($q) => $q->whereDate('data_entrega', today()))
            ->when($periodo === 'amanha', fn ($q) => $q->whereDate('data_entrega', today()->addDay()))
            ->when($periodo === 'semana', fn ($q) => $q->whereBetween('data_entrega', [today(), today()->addDays(7)->endOfDay()]))
            ->orderBy('data_entrega')
            ->get();

        $colunas = [
            'pendente' => $emAberto->where('status', StatusPedido::Pendente),
            'andamento' => $emAberto->where('status', StatusPedido::EmAndamento),
            'finalizados' => $this->buscar($request)
                ->tap($comItens)
                ->where('status', StatusPedido::Finalizado)
                ->whereDate('updated_at', today())
                ->orderByDesc('updated_at')
                ->get(),
        ];

        return view('pedidos.gerenciar', compact('colunas', 'periodos', 'periodo'));
    }

    public function iniciar($id)
    {
        $this->mudarStatus($id, StatusPedido::EmAndamento);

        return redirect()->route('pedidos.gerenciar', request()->only('periodo', 'search'))
            ->with('msg', 'Pedido em preparo.');
    }

    public function historico(Request $request)
    {
        $pedidos = $this->buscar($request)
            ->whereNotIn('status', StatusPedido::emAberto())
            ->orderByDesc('data_entrega')
            ->get();

        return view('pedidos.historico', compact('pedidos'));
    }

    public function cancelar($id)
    {
        $this->mudarStatus($id, StatusPedido::Cancelado);

        return redirect()->route('pedidos.gerenciar')->with('msg', 'Pedido cancelado com sucesso!');
    }

    public function finalizar($id)
    {
        $this->mudarStatus($id, StatusPedido::Finalizado);

        return redirect()->route('pedidos.gerenciar')->with('msg', 'Pedido finalizado com sucesso!');
    }

    public function ativar($id)
    {
        $this->mudarStatus($id, StatusPedido::Pendente);

        return redirect()->route('pedidos.historico')->with('msg', 'Pedido ativado com sucesso!');
    }

    public function imprimir($id)
    {
        $pedido = Pedido::with('itens.produto', 'itens.configuracoes.produtoConfiguracao.produtoOpcao')->findOrFail($id);

        return view('pedidos.print', compact('pedido'));
    }

    // ---------------------------------------------------------------------
    // Painel: pedido manual
    // ---------------------------------------------------------------------

    public function formularioCriar()
    {
        $produtos = Produtos::where('ativo', true)->orderBy('nome')->get();

        return view('pedidos.create', compact('produtos'));
    }

    public function criarPedidos(Request $request)
    {
        $request->validate([
            'nome_cliente' => 'required|string|max:255',
            'data_entrega' => 'required|date|after:now',
            'numero_contato' => 'nullable|string|max:20',
            'observacao' => 'nullable|string|max:2000',
            'tipo_entrega' => 'required|in:entrega,retirada',
            'foto_inspiracao' => self::REGRA_FOTO,
            'itens' => 'required|array|min:1',
            'itens.*.produto_id' => 'required|exists:produtos,id',
            'itens.*.quantidade' => 'required|integer|min:1',
            ...$this->regrasEndereco($request, obrigatorio: false),
        ]);

        $foto = $this->enviarFoto($request->file('foto_inspiracao'));

        try {
            $pedido = DB::transaction(function () use ($request, $foto) {
                $pedido = Pedido::create([
                    'nome_cliente' => $request->nome_cliente,
                    'numero_contato' => $request->numero_contato,
                    'tipo_entrega' => $request->tipo_entrega,
                    'data_entrega' => $request->data_entrega,
                    'observacao' => $request->observacao,
                    ...$this->dadosEndereco($request),
                    'status' => StatusPedido::Pendente,
                    'foto_inspiracao' => $foto['url'] ?? null,
                    'itens_pedido' => [],
                ]);

                foreach ($request->itens as $item) {
                    $produto = Produtos::findOrFail($item['produto_id']);
                    $this->gravarItem($pedido, $produto, (int) $item['quantidade'], ['preco_adicional' => 0, 'configuracoes' => []]);
                }

                $pedido->recalcularResumo();

                return $pedido;
            });
        } catch (Throwable $e) {
            $this->removerFoto($foto);
            throw $e;
        }

        // Produtos com opções (sabor, recheio...) são configurados na tela de edição
        $temOpcoes = $pedido->itens()->whereHas('produto.opcoes', fn ($q) => $q->where('ativo', true))->exists();
        if ($temOpcoes) {
            return redirect()->route('pedidos.edit', $pedido->id)
                ->with('success', 'Pedido criado. Escolha agora as opções dos produtos e clique em Atualizar.');
        }

        return redirect()->route('pedidos.gerenciar')->with('success', 'Pedido criado com sucesso!');
    }

    // ---------------------------------------------------------------------
    // Painel: edição de pedido
    // ---------------------------------------------------------------------

    public function editar($id)
    {
        $pedido = Pedido::with('itens.produto', 'itens.configuracoes.produtoConfiguracao')->findOrFail($id);

        // Produtos ativos + os que já estão no pedido (mesmo se desativados depois),
        // para que o item não troque de produto sozinho ao salvar
        $idsNoPedido = $pedido->itens->pluck('produto_id');
        $produtos = Produtos::where('ativo', true)
            ->orWhereIn('id', $idsNoPedido)
            ->with([
                'opcoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
                'opcoes.configuracoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
            ])
            ->orderBy('nome')
            ->get();

        return view('pedidos.edit', compact('pedido', 'produtos'));
    }

    public function atualizar(Request $request, $id)
    {
        $pedido = Pedido::findOrFail($id);

        $request->validate([
            'nome_cliente' => 'required|string|max:255',
            'tipo_entrega' => 'required|in:entrega,retirada',
            'data_entrega' => 'required|date',
            'numero_contato' => 'nullable|string|max:20',
            'observacao' => 'nullable|string|max:2000',
            'image' => self::REGRA_FOTO,
            'itens' => 'required|array|min:1',
            'itens.*.id' => 'nullable|integer',
            'itens.*.produto_id' => 'required|exists:produtos,id',
            'itens.*.quantidade' => 'required|integer|min:1',
            'itens.*.configuracoes' => 'nullable|array',
            ...$this->regrasEndereco($request, obrigatorio: false),
        ]);

        // Valida as opções de todos os itens antes de gravar qualquer coisa
        $itens = [];
        $erros = [];
        foreach (array_values($request->itens) as $i => $item) {
            $produto = Produtos::findOrFail($item['produto_id']);
            $processado = $this->opcoesProduto->processar($produto, $item['configuracoes'] ?? []);
            foreach ($processado['erros'] as $erro) {
                $erros["itens.{$i}"] = "{$produto->nome}: {$erro}";
            }

            // Um item só pode ser alterado pelo pedido ao qual pertence
            $existente = ! empty($item['id'])
                ? PedidoItem::where('pedido_id', $pedido->id)->findOrFail($item['id'])
                : null;

            $itens[] = [$existente, $produto, (int) $item['quantidade'], $processado];
        }
        if ($erros) {
            throw ValidationException::withMessages($erros);
        }

        $foto = $this->enviarFoto($request->file('image'));

        try {
            DB::transaction(function () use ($pedido, $request, $itens, $foto) {
                $pedido->update([
                    'nome_cliente' => $request->nome_cliente,
                    'tipo_entrega' => $request->tipo_entrega,
                    'data_entrega' => $request->data_entrega,
                    'numero_contato' => $request->numero_contato,
                    'observacao' => $request->observacao,
                    ...$this->dadosEndereco($request),
                    ...($foto ? ['foto_inspiracao' => $foto['url']] : []),
                ]);

                $mantidos = [];
                foreach ($itens as [$existente, $produto, $quantidade, $processado]) {
                    $mantidos[] = $this->gravarItem($pedido, $produto, $quantidade, $processado, $existente)->id;
                }

                PedidoItem::where('pedido_id', $pedido->id)->whereNotIn('id', $mantidos)->delete();

                $pedido->recalcularResumo();
            });
        } catch (Throwable $e) {
            $this->removerFoto($foto);
            throw $e;
        }

        return redirect()->route('pedidos.gerenciar')->with('success', 'Pedido atualizado com sucesso!');
    }

    // ---------------------------------------------------------------------
    // Apoio
    // ---------------------------------------------------------------------

    /** Grava (ou atualiza) um item e as opções escolhidas, com o preço vindo do banco. */
    private function gravarItem(Pedido $pedido, Produtos $produto, int $quantidade, array $processado, ?PedidoItem $item = null): PedidoItem
    {
        $dados = [
            'pedido_id' => $pedido->id,
            'produto_id' => $produto->id,
            'quantidade' => $quantidade,
            'preco_unitario' => (float) $produto->preco + $processado['preco_adicional'],
        ];

        if ($item) {
            $item->update($dados);
            $item->configuracoes()->delete();
        } else {
            $item = PedidoItem::create($dados);
        }

        foreach ($processado['configuracoes'] as $configuracao) {
            PedidoItemConfiguracao::create([
                'pedido_item_id' => $item->id,
                'produto_opcao_id' => $configuracao->produto_opcao_id,
                'produto_configuracao_id' => $configuracao->id,
                'quantidade' => 1,
            ]);
        }

        return $item;
    }

    private function mudarStatus($id, StatusPedido $status): void
    {
        $pedido = Pedido::findOrFail($id);
        $pedido->status = $status;
        $pedido->save();
    }

    private function buscar(Request $request)
    {
        $busca = trim((string) $request->input('search'));

        return Pedido::query()->when($busca !== '', function ($query) use ($busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('nome_cliente', 'like', "%{$busca}%")
                    ->orWhere('numero_contato', 'like', "%{$busca}%");
                if (ctype_digit($busca)) {
                    $q->orWhere('id', (int) $busca);
                }
            });
        });
    }

    /** Endereço obrigatório só quando o pedido é para entrega e o formulário exige. */
    private function regrasEndereco(Request $request, bool $obrigatorio): array
    {
        $exigir = $obrigatorio && $request->input('tipo_entrega') === 'entrega' ? 'required' : 'nullable';

        return [
            'rua' => "{$exigir}|string|max:255",
            'bairro' => "{$exigir}|string|max:255",
            'numero' => "{$exigir}|string|max:10",
            'cep' => [$exigir, self::REGRA_CEP],
            'quadra' => 'nullable|string|max:20',
            'lote' => 'nullable|string|max:20',
        ];
    }

    private function dadosEndereco(Request $request): array
    {
        if ($request->input('tipo_entrega') !== 'entrega') {
            return array_fill_keys(['rua', 'bairro', 'numero', 'quadra', 'lote', 'cep'], null);
        }

        return $request->only(['rua', 'bairro', 'numero', 'quadra', 'lote', 'cep']);
    }

    /** Horários oferecidos no checkout, entre a abertura e o fechamento da loja. */
    private function horariosDisponiveis(): array
    {
        $inicio = Carbon::createFromFormat('H:i', config('loja.hora_abertura'));
        $fim = Carbon::createFromFormat('H:i', config('loja.hora_fechamento'));
        $intervalo = max(15, (int) config('loja.intervalo_horarios'));

        $horarios = [];
        for ($hora = $inicio->copy(); $hora->lte($fim); $hora->addMinutes($intervalo)) {
            $horarios[] = $hora->format('H:i');
        }

        return $horarios;
    }

    /** Antecedência mínima e horário de funcionamento definidos em config/loja.php. */
    private function regraHorarioDeEntrega(): Closure
    {
        return function (string $attribute, $value, Closure $fail) {
            try {
                $data = Carbon::parse($value);
            } catch (Throwable) {
                return;
            }

            $antecedencia = config('loja.antecedencia_horas');
            $abertura = config('loja.hora_abertura');
            $fechamento = config('loja.hora_fechamento');
            $hora = $data->format('H:i');

            if ($data->lt(now()->addHours($antecedencia)) || $hora < $abertura || $hora > $fechamento) {
                $fail("Pedidos com no mínimo {$antecedencia} horas de antecedência, entre {$abertura} e {$fechamento}.");
            }
        };
    }

    /** Envia a foto ao Cloudinary. Retorna url e public_id, ou null sem foto. */
    private function enviarFoto(?UploadedFile $arquivo): ?array
    {
        if (! $arquivo) {
            return null;
        }

        $upload = app(Cloudinary::class)->uploadApi()->upload($arquivo->getRealPath(), [
            'folder' => 'bolos_inspiracao',
            'transformation' => [
                'quality' => 'auto',
                'fetch_format' => 'auto',
            ],
        ]);

        return ['url' => $upload['secure_url'], 'public_id' => $upload['public_id']];
    }

    /** Remove do Cloudinary uma foto enviada para um pedido que não chegou a ser salvo. */
    private function removerFoto(?array $foto): void
    {
        if (! $foto) {
            return;
        }

        try {
            app(Cloudinary::class)->uploadApi()->destroy($foto['public_id']);
        } catch (Throwable) {
            report('Não foi possível remover a foto órfã '.$foto['public_id']);
        }
    }

    private function mensagemWhatsApp(Pedido $pedido): string
    {
        $real = fn ($valor) => 'R$ '.number_format((float) $valor, 2, ',', '.');

        $mensagem = "Olá, gostaria de fazer um pedido!\n"
            ."\nPedido nº {$pedido->id}\n"
            ."Cliente: {$pedido->nome_cliente}\n"
            ."Número para contato: {$pedido->numero_contato}\n"
            .'Data de Entrega: '.$pedido->data_entrega->format('d/m/Y H:i')."\n"
            .'Tipo de Entrega: '.ucfirst($pedido->tipo_entrega)."\n"
            .'Total: '.$real($pedido->total)."\n"
            .'Foto de Inspiração: '.($pedido->foto_inspiracao ?? 'Não fornecida')."\n"
            ."Itens do Pedido:\n";

        foreach ($pedido->itens_pedido as $item) {
            $mensagem .= "- {$item['produto']} (x{$item['quantidade']}) - ".$real($item['preco_unitario'])."\n";

            foreach (collect($item['configuracoes'])->groupBy('opcao') as $opcao => $configs) {
                $textos = $configs->map(fn ($c) => $c['configuracao']
                    .($c['preco_adicional'] > 0 ? ' (+'.$real($c['preco_adicional']).')' : ''));
                $mensagem .= "  └ {$opcao}: ".$textos->implode(', ')."\n";
            }
        }

        if (! empty($pedido->observacao)) {
            $mensagem .= "\nObservação: {$pedido->observacao}\n";
        }

        if ($pedido->tipo_entrega === 'entrega') {
            $mensagem .= "\nEndereço de Entrega:\n"
                ."{$pedido->rua}, Nº {$pedido->numero}, Bairro {$pedido->bairro}\n";
            if ($pedido->quadra) {
                $mensagem .= "Quadra: {$pedido->quadra} ";
            }
            if ($pedido->lote) {
                $mensagem .= "Lote: {$pedido->lote} ";
            }
            $mensagem .= "\nCEP: {$pedido->cep}\n"
                ."\nValor da Entrega: a combinar\n";
        }

        $mensagem .= "\nAguardo a confirmação! Obrigado(a).";

        return $mensagem;
    }
}
