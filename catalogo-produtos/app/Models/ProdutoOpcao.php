<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProdutoOpcao extends Model
{
    use HasFactory;

    protected $table = 'produto_opcoes';

    protected $fillable = [
        'produto_id',
        'categoria',
        'nome',
        'tipo',
        'quantidade_minima',
        'quantidade_maxima',
        'obrigatorio',
        'ativo',
        'ordem',
    ];

    protected $casts = [
        'obrigatorio' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function produto()
    {
        return $this->belongsTo(Produtos::class, 'produto_id');
    }

    public function configuracoes()
    {
        return $this->hasMany(ProdutoConfiguracao::class, 'produto_opcao_id');
    }

    /** Indica se algum pedido já registrou uma escolha desta opção. */
    public function usadaEmPedidos(): bool
    {
        return PedidoItemConfiguracao::where('produto_opcao_id', $this->id)->exists();
    }
}
