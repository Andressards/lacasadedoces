<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Produtos;
use App\Services\Carrinho;
use App\Services\OpcoesProduto;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    public function __construct(
        private Carrinho $carrinho,
        private OpcoesProduto $opcoesProduto,
    ) {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $categoriaAtual = $request->integer('categoria') ?: null;

        // Categorias com pelo menos um produto disponível, para os filtros
        $categoriasMenu = Categoria::where('ativo', true)
            ->whereHas('produtos', fn ($q) => $q->where('ativo', true))
            ->orderBy('nome')
            ->get(['id', 'nome']);

        $produtos = Produtos::disponiveis()
            ->with('categoria')
            ->withCount(['opcoes as opcoes_count' => fn ($q) => $q->where('ativo', true)->where('tipo', '!=', 'quantidade_fixa')])
            ->when($search !== '', fn ($q) => $q->where('nome', 'like', "%{$search}%"))
            ->when($categoriaAtual, fn ($q) => $q->where('categoria_id', $categoriaAtual))
            ->orderBy('nome')
            ->get();

        return view('catalogo.index', compact('produtos', 'categoriasMenu', 'categoriaAtual', 'search'));
    }

    public function show($id)
    {
        $produto = $this->produtoComOpcoes($id);

        return view('catalogo.show', compact('produto'));
    }

    public function adicionarCarrinho(Request $request)
    {
        $request->validate([
            'produto_id' => 'required|integer',
            'quantidade' => 'required|integer|min:1|max:100',
            'opcoes' => 'nullable|array',
        ]);

        $produto = Produtos::disponiveis()->find($request->produto_id);
        if (! $produto) {
            return redirect()->route('catalogo.index')->with('error', 'Este produto não está mais disponível.');
        }

        $processado = $this->opcoesProduto->processar($produto, $request->input('opcoes', []));
        if ($processado['erros']) {
            return back()->withErrors($processado['erros'])->withInput();
        }

        $itens = $this->carrinho->itens();
        $chave = $this->carrinho->chave($produto->id, $processado['opcoes']);

        // O mesmo produto com as mesmas opções soma a quantidade em vez de substituir
        $quantidade = (int) $request->quantidade + (int) ($itens[$chave]['quantidade'] ?? 0);
        $itens[$chave] = $this->carrinho->montarItem($produto, $quantidade, $processado);
        $this->carrinho->salvar($itens);

        return redirect()->route('catalogo.carrinho')->with('success', 'Produto adicionado ao carrinho!');
    }

    public function exibirCarrinho()
    {
        $resultado = $this->carrinho->recalcular();
        $itensCarrinho = $resultado['itens'];

        if ($aviso = Carrinho::mensagemRemovidos($resultado['removidos'])) {
            session()->now('error', $aviso);
        }

        return view('catalogo.carrinho', compact('itensCarrinho'));
    }

    public function atualizarCarrinho(Request $request, $id)
    {
        $request->validate([
            'quantidade' => 'required|integer|min:1|max:100',
        ]);

        $itens = $this->carrinho->itens();
        if (isset($itens[$id])) {
            $itens[$id]['quantidade'] = (int) $request->quantidade;
            $this->carrinho->salvar($itens);
            $this->carrinho->recalcular();
        }

        return back()->with('success', 'Quantidade do produto atualizada!');
    }

    public function removerDoCarrinho($id)
    {
        $itens = $this->carrinho->itens();
        if (isset($itens[$id])) {
            unset($itens[$id]);
            $this->carrinho->salvar($itens);
        }

        return back()->with('success', 'Item removido do carrinho!');
    }

    public function editarConfiguracao($id)
    {
        $itens = $this->carrinho->itens();
        if (! isset($itens[$id])) {
            return redirect()->route('catalogo.carrinho')->with('error', 'Item não encontrado no carrinho.');
        }

        $item = $itens[$id];
        $produto = $this->produtoComOpcoes($item['id']);

        return view('catalogo.editar-configuracao', compact('produto', 'item', 'id'));
    }

    public function atualizarConfiguracao(Request $request, $id)
    {
        $itens = $this->carrinho->itens();
        if (! isset($itens[$id])) {
            return redirect()->route('catalogo.carrinho')->with('error', 'Item não encontrado no carrinho.');
        }

        $request->validate([
            'quantidade' => 'required|integer|min:1|max:100',
            'opcoes' => 'nullable|array',
        ]);

        $produto = Produtos::disponiveis()->find($itens[$id]['id']);
        if (! $produto) {
            unset($itens[$id]);
            $this->carrinho->salvar($itens);

            return redirect()->route('catalogo.carrinho')->with('error', 'Este produto não está mais disponível.');
        }

        $processado = $this->opcoesProduto->processar($produto, $request->input('opcoes', []));
        if ($processado['erros']) {
            return back()->withErrors($processado['erros'])->withInput();
        }

        // Se a nova combinação já existir em outra linha, as duas são unidas
        unset($itens[$id]);
        $chave = $this->carrinho->chave($produto->id, $processado['opcoes']);
        $quantidade = (int) $request->quantidade + (int) ($itens[$chave]['quantidade'] ?? 0);
        $itens[$chave] = $this->carrinho->montarItem($produto, $quantidade, $processado);
        $this->carrinho->salvar($itens);

        $destino = $request->input('de') === 'checkout' ? 'pedido.formulario' : 'catalogo.carrinho';

        return redirect()->route($destino)->with('success', 'Escolhas do item atualizadas!');
    }

    /** Produto disponível com apenas as opções e valores ativos. Inativo = 404. */
    private function produtoComOpcoes($id): Produtos
    {
        return Produtos::disponiveis()
            ->with([
                'categoria',
                'opcoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
                'opcoes.configuracoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
            ])
            ->findOrFail($id);
    }
}
