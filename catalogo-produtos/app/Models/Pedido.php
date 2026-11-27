<?php

namespace App\Models;

use App\Enums\StatusPedido;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome_cliente',
        'tipo_entrega',
        'data_entrega',
        'observacao',
        'rua',
        'bairro',
        'numero',
        'quadra',
        'lote',
        'cep',
        'numero_contato',
        'itens_pedido',
        'total',
        'status',
        'foto_inspiracao',
    ];

    protected $casts = [
        'itens_pedido' => 'array',
        'data_entrega' => 'datetime',
        'total' => 'decimal:2',
        'status' => StatusPedido::class,
    ];

    public function itens()
    {
        return $this->hasMany(PedidoItem::class);
    }

    /**
     * Atualiza o resumo em JSON e o total a partir de pedido_itens,
     * que é a fonte de verdade dos itens do pedido.
     */
    public function recalcularResumo(): void
    {
        $this->load('itens.produto', 'itens.configuracoes.produtoConfiguracao.produtoOpcao');

        $this->itens_pedido = $this->itens->map(fn (PedidoItem $item) => [
            'produto_id' => $item->produto_id,
            'produto' => $item->produto?->nome,
            'quantidade' => $item->quantidade,
            'preco_unitario' => (float) $item->preco_unitario,
            'configuracoes' => $item->configuracoes->map(fn ($c) => [
                'opcao' => $c->produtoConfiguracao?->produtoOpcao?->nome,
                'configuracao' => $c->produtoConfiguracao?->valor,
                'preco_adicional' => (float) $c->produtoConfiguracao?->preco_adicional,
            ])->values()->all(),
        ])->values()->all();

        $this->total = $this->itens->sum(fn (PedidoItem $item) => $item->quantidade * $item->preco_unitario);

        $this->save();
    }
}
