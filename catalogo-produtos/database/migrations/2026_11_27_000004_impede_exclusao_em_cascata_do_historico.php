<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Antes, excluir uma categoria apagava seus produtos, e excluir um produto ou
     * uma opção apagava os itens e as escolhas dos pedidos já feitos.
     * Agora o banco recusa essas exclusões enquanto houver pedidos ligados a elas.
     */
    private array $chaves = [
        ['produtos', 'categoria_id', 'categorias'],
        ['pedido_itens', 'produto_id', 'produtos'],
        ['pedido_item_configuracoes', 'produto_opcao_id', 'produto_opcoes'],
        ['pedido_item_configuracoes', 'produto_configuracao_id', 'produto_configuracoes'],
    ];

    public function up(): void
    {
        $this->recriar('restrictOnDelete');
    }

    public function down(): void
    {
        $this->recriar('cascadeOnDelete');
    }

    private function recriar(string $regra): void
    {
        foreach ($this->chaves as [$tabela, $coluna, $referencia]) {
            Schema::table($tabela, function (Blueprint $table) use ($coluna, $referencia, $regra) {
                $table->dropForeign([$coluna]);
                $table->foreign($coluna)->references('id')->on($referencia)->{$regra}();
            });
        }
    }
};
