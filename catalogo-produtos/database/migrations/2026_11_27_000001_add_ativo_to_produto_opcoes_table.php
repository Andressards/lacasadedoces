<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Opções usadas em pedidos passam a ser desativadas em vez de excluídas,
     * para que o histórico dos pedidos continue completo.
     */
    public function up(): void
    {
        Schema::table('produto_opcoes', function (Blueprint $table) {
            $table->boolean('ativo')->default(true)->after('obrigatorio');
        });
    }

    public function down(): void
    {
        Schema::table('produto_opcoes', function (Blueprint $table) {
            $table->dropColumn('ativo');
        });
    }
};
