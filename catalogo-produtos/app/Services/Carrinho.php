<?php

namespace App\Services;

use App\Models\Produtos;

/**
 * Carrinho guardado na sessão do cliente.
 *
 * Cada item guarda o produto, a quantidade e as opções escolhidas. Os preços são
 * sempre recalculados a partir do banco, para refletir mudanças feitas pela loja.
 */
class Carrinho
{
    public function __construct(private OpcoesProduto $opcoesProduto)
    {
    }

    public function itens(): array
    {
        return session('carrinho', []);
    }

    public function salvar(array $itens): void
    {
        session()->put('carrinho', $itens);
    }

    public function limpar(): void
    {
        session()->forget('carrinho');
    }

    /** Chave do item: o mesmo produto com as mesmas opções ocupa uma única linha. */
    public function chave(int $produtoId, array $opcoes): string
    {
        ksort($opcoes);

        return $produtoId.'_'.md5(serialize($opcoes));
    }

    /** Monta um item a partir de dados já validados. */
    public function montarItem(Produtos $produto, int $quantidade, array $processado): array
    {
        $unitario = (float) $produto->preco + $processado['preco_adicional'];

        return [
            'id' => $produto->id,
            'nome' => $produto->nome,
            'preco' => (float) $produto->preco,
            'preco_adicional' => $processado['preco_adicional'],
            'imagem' => $produto->imagem,
            'quantidade' => $quantidade,
            'opcoes' => $processado['opcoes'],
            'resumo' => $processado['resumo'] ?? [],
            'preco_total' => round($unitario * $quantidade, 2),
        ];
    }

    /** Quantidade total de unidades no carrinho (para o contador do topo). */
    public function quantidadeTotal(): int
    {
        return (int) collect($this->itens())->sum('quantidade');
    }

    public function total(array $itens): float
    {
        return round(collect($itens)->sum('preco_total'), 2);
    }

    /**
     * Recalcula preços com os valores atuais e remove itens que não podem mais ser
     * vendidos (produto ou categoria desativados, opções que mudaram).
     *
     * @return array{itens: array, removidos: array<string>}
     */
    public function recalcular(): array
    {
        $itens = [];
        $removidos = [];

        foreach ($this->itens() as $chave => $item) {
            $produto = Produtos::disponiveis()->find($item['id'] ?? null);
            if (! $produto) {
                $removidos[] = $item['nome'] ?? 'Produto';
                continue;
            }

            $processado = $this->opcoesProduto->processar($produto, $item['opcoes'] ?? []);
            if ($processado['erros']) {
                $removidos[] = $produto->nome;
                continue;
            }

            $itens[$chave] = $this->montarItem($produto, (int) $item['quantidade'], $processado);
        }

        $this->salvar($itens);

        return ['itens' => $itens, 'removidos' => $removidos];
    }

    public static function mensagemRemovidos(array $removidos): ?string
    {
        if (! $removidos) {
            return null;
        }

        return 'Removemos do carrinho itens que não estão mais disponíveis ou cujas opções mudaram: '
            .implode(', ', $removidos).'. Adicione-os novamente, se quiser.';
    }
}
