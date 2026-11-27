<?php

namespace App\Services;

use App\Models\Produtos;

/**
 * Valida as opções escolhidas para um produto e calcula o preço adicional.
 *
 * É o único lugar que conhece as regras de opções (obrigatória, mínimo, máximo,
 * quantidade fixa), usado pelo carrinho, pelo checkout e pela edição de pedidos.
 */
class OpcoesProduto
{
    /**
     * @param  array  $recebidas  [opcaoId => configId] ou [opcaoId => [configId, ...]]
     * @return array{erros: array<string, string>, preco_adicional: float, opcoes: array, configuracoes: array}
     */
    public function processar(Produtos $produto, array $recebidas): array
    {
        $produto->load([
            'opcoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
            'opcoes.configuracoes' => fn ($q) => $q->where('ativo', true)->orderBy('ordem'),
        ]);

        $erros = [];
        $opcoes = [];
        $configuracoes = [];
        $resumo = [];
        $precoAdicional = 0.0;

        foreach ($produto->opcoes as $opcao) {
            // Quantidade fixa é só informativa: o cliente não escolhe nada
            if ($opcao->tipo === 'quantidade_fixa') {
                continue;
            }

            $ids = $recebidas[$opcao->id] ?? [];
            $ids = array_values(array_filter((array) $ids, fn ($id) => $id !== null && $id !== ''));
            $chave = "opcoes.{$opcao->id}";

            // Só aceita valores que pertencem a esta opção (impede misturar opções de outro produto)
            $validas = $opcao->configuracoes->keyBy('id');
            $escolhidas = [];
            foreach ($ids as $id) {
                if (! $validas->has((int) $id)) {
                    $erros[$chave] = "Escolha inválida em '{$opcao->nome}'.";
                    continue 2;
                }
                $escolhidas[(int) $id] = $validas->get((int) $id);
            }
            $total = count($escolhidas);

            if ($opcao->obrigatorio && $total === 0) {
                $erros[$chave] = "A opção '{$opcao->nome}' é obrigatória.";
                continue;
            }

            if ($opcao->tipo === 'selecao_unica' && $total > 1) {
                $erros[$chave] = "A opção '{$opcao->nome}' permite apenas uma escolha.";
                continue;
            }

            if ($opcao->tipo === 'selecao_multipla' && $total > 0) {
                if ($opcao->quantidade_minima && $total < $opcao->quantidade_minima) {
                    $erros[$chave] = "A opção '{$opcao->nome}' requer no mínimo {$opcao->quantidade_minima} seleções.";
                    continue;
                }
                if ($opcao->quantidade_maxima && $total > $opcao->quantidade_maxima) {
                    $erros[$chave] = "A opção '{$opcao->nome}' permite no máximo {$opcao->quantidade_maxima} seleções.";
                    continue;
                }
            }

            if ($total === 0) {
                continue;
            }

            $opcoes[$opcao->id] = $opcao->tipo === 'selecao_unica'
                ? array_key_first($escolhidas)
                : array_keys($escolhidas);

            foreach ($escolhidas as $configuracao) {
                $configuracoes[] = $configuracao;
                $precoAdicional += (float) $configuracao->preco_adicional;
            }

            $resumo[] = [
                'opcao' => nome_curto_opcao($opcao->nome),
                'valores' => collect($escolhidas)->pluck('valor')->implode(', '),
            ];
        }

        ksort($opcoes);

        return [
            'erros' => $erros,
            'preco_adicional' => round($precoAdicional, 2),
            'opcoes' => $opcoes,
            'configuracoes' => $configuracoes,
            'resumo' => $resumo,
        ];
    }
}
