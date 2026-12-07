<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria a chave estrangeira pedido_itens.pedido_id -> pedidos.id.
     *
     * Antes ela era criada junto com pedido_itens, antes de "pedidos" existir, o que
     * fazia "php artisan migrate" falhar em um banco vazio. Bancos que já têm a
     * chave (como o de produção) não são alterados.
     */
    public function up(): void
    {
        $existe = collect(Schema::getForeignKeys('pedido_itens'))
            ->contains(fn ($fk) => $fk['columns'] === ['pedido_id']);

        if (! $existe) {
            Schema::table('pedido_itens', function (Blueprint $table) {
                $table->foreign('pedido_id')->references('id')->on('pedidos')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // A chave faz parte do esquema original; não é removida.
    }
};
