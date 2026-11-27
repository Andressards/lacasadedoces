<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produtos extends Model
{
    use HasFactory;

    protected $table = 'produtos';

    protected $fillable = ['nome', 'descricao', 'preco', 'imagem', 'categoria_id', 'ativo'];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function opcoes()
    {
        return $this->hasMany(ProdutoOpcao::class, 'produto_id');
    }

    /** Produtos que o cliente pode ver e comprar: ativos e de categoria ativa. */
    public function scopeDisponiveis(Builder $query): Builder
    {
        return $query->where('ativo', true)
            ->whereHas('categoria', fn ($q) => $q->where('ativo', true));
    }
}
