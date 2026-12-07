<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Os status eram gravados com grafias diferentes ("pendente", "Cancelado",
     * "Finalizado"). Passam a ser sempre minúsculos, como no enum StatusPedido.
     */
    public function up(): void
    {
        DB::table('pedidos')->update(['status' => DB::raw('LOWER(status)')]);
    }

    public function down(): void
    {
        // Não há como saber a grafia original; os valores minúsculos continuam válidos.
    }
};
