<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->decimal('total', 10, 2)->default(0)->after('itens_pedido');
        });

        // Preenche o total dos pedidos que já existem a partir dos itens gravados
        DB::table('pedidos')->update([
            'total' => DB::raw('(SELECT COALESCE(SUM(quantidade * preco_unitario), 0) FROM pedido_itens WHERE pedido_itens.pedido_id = pedidos.id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn('total');
        });
    }
};
