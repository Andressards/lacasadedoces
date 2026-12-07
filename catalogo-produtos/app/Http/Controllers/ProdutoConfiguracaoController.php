<?php

namespace App\Http\Controllers;

use App\Models\ProdutoConfiguracao;
use App\Models\ProdutoOpcao;
use App\Models\Produtos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdutoConfiguracaoController extends Controller
{
    public function index()
    {
        $produtos = Produtos::with([
            'opcoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
            'opcoes.configuracoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
        ])->get();

        return view('configuracoes.index', compact('produtos'));
    }

    public function create($produtoId)
    {
        $produto = Produtos::findOrFail($produtoId);

        return view('configuracoes.create', compact('produto'));
    }

    public function store(Request $request, $produtoId)
    {
        $produto = Produtos::findOrFail($produtoId);
        $dados = $this->validar($request);

        DB::transaction(function () use ($produto, $dados) {
            $opcao = ProdutoOpcao::create([
                ...$dados['opcao'],
                'produto_id' => $produto->id,
                'ordem' => (int) ProdutoOpcao::where('produto_id', $produto->id)->max('ordem') + 1,
            ]);

            foreach ($dados['configuracoes'] as $ordem => $config) {
                $opcao->configuracoes()->create([...$config, 'ordem' => $ordem]);
            }
        });

        return redirect()->route('produtos.configuracoes.index')->with('success', 'Configuração criada com sucesso!');
    }

    public function edit($produtoId, $opcaoId)
    {
        $produto = Produtos::findOrFail($produtoId);
        $opcao = $this->opcaoDoProduto($produto, $opcaoId);
        $opcao->load(['configuracoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem')]);

        return view('configuracoes.edit', compact('produto', 'opcao'));
    }

    public function update(Request $request, $produtoId, $opcaoId)
    {
        $produto = Produtos::findOrFail($produtoId);
        $opcao = $this->opcaoDoProduto($produto, $opcaoId);
        $dados = $this->validar($request);

        DB::transaction(function () use ($opcao, $dados) {
            $opcao->update($dados['opcao']);

            // Atualiza os valores pelo id, para não apagar as escolhas dos pedidos antigos
            $mantidos = [];
            foreach ($dados['configuracoes'] as $ordem => $config) {
                $existente = isset($config['id'])
                    ? $opcao->configuracoes()->whereKey($config['id'])->first()
                    : null;
                unset($config['id']);

                if ($existente) {
                    $existente->update([...$config, 'ordem' => $ordem, 'ativo' => true]);
                    $mantidos[] = $existente->id;
                } else {
                    $mantidos[] = $opcao->configuracoes()->create([...$config, 'ordem' => $ordem])->id;
                }
            }

            // Valores retirados: desativados se já foram usados em pedidos, excluídos se não
            foreach ($opcao->configuracoes()->whereNotIn('id', $mantidos)->get() as $removido) {
                $removido->usadaEmPedidos() ? $removido->update(['ativo' => false]) : $removido->delete();
            }
        });

        return redirect()->route('produtos.configuracoes.index')->with('success', 'Configuração atualizada com sucesso!');
    }

    public function destroy($produtoId, $opcaoId)
    {
        $produto = Produtos::findOrFail($produtoId);
        $opcao = $this->opcaoDoProduto($produto, $opcaoId);

        if ($opcao->usadaEmPedidos()) {
            // Mantém o histórico dos pedidos; a opção só deixa de aparecer no catálogo
            $opcao->update(['ativo' => false]);
        } else {
            $opcao->delete();
        }

        return redirect()->route('produtos.configuracoes.index')->with('success', 'Configuração removida com sucesso!');
    }

    private function opcaoDoProduto(Produtos $produto, $opcaoId): ProdutoOpcao
    {
        return ProdutoOpcao::where('produto_id', $produto->id)->where('ativo', true)->findOrFail($opcaoId);
    }

    /** Regras comuns a criar e editar. Campos de quantidade ocultos chegam vazios e são ignorados. */
    private function validar(Request $request): array
    {
        $request->validate([
            'categoria' => 'required|string|max:50',
            'nome' => 'required|string|max:255',
            'tipo' => 'required|in:selecao_unica,selecao_multipla,quantidade_fixa',
            'quantidade_fixa' => 'nullable|required_if:tipo,quantidade_fixa|integer|min:1',
            'quantidade_minima' => 'nullable|required_if:tipo,selecao_multipla|integer|min:1',
            'quantidade_maxima' => 'nullable|required_if:tipo,selecao_multipla|integer|min:1|gte:quantidade_minima',
            'obrigatorio' => 'nullable|boolean',
            'configuracoes' => 'required|array|min:1',
            'configuracoes.*.id' => 'nullable|integer',
            'configuracoes.*.valor' => 'required|string|max:255',
            'configuracoes.*.descricao' => 'nullable|string|max:255',
            'configuracoes.*.preco_adicional' => 'nullable|numeric|min:0|max:99999',
        ], [
            'quantidade_maxima.gte' => 'A quantidade máxima deve ser maior ou igual à mínima.',
            'configuracoes.*.preco_adicional.min' => 'O preço adicional não pode ser negativo.',
        ]);

        [$minima, $maxima] = match ($request->tipo) {
            'selecao_multipla' => [(int) $request->quantidade_minima, (int) $request->quantidade_maxima],
            'quantidade_fixa' => [(int) $request->quantidade_fixa, (int) $request->quantidade_fixa],
            default => [null, null],
        };

        return [
            'opcao' => [
                'categoria' => $request->categoria,
                'nome' => $request->nome,
                'tipo' => $request->tipo,
                'quantidade_minima' => $minima,
                'quantidade_maxima' => $maxima,
                // Quantidade fixa é informativa: o cliente não escolhe, então nunca é obrigatória
                'obrigatorio' => $request->tipo !== 'quantidade_fixa' && $request->boolean('obrigatorio'),
            ],
            'configuracoes' => collect($request->configuracoes)->values()->map(fn ($c) => array_filter([
                'id' => $c['id'] ?? null,
                'valor' => $c['valor'],
                'descricao' => $c['descricao'] ?? null,
                'preco_adicional' => (float) ($c['preco_adicional'] ?? 0),
            ], fn ($v, $k) => $k !== 'id' || $v !== null, ARRAY_FILTER_USE_BOTH))->all(),
        ];
    }
}
