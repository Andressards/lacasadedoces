<?php

namespace App\Enums;

enum StatusPedido: string
{
    case Pendente = 'pendente';
    case EmAndamento = 'em andamento';
    case Finalizado = 'finalizado';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::EmAndamento => 'Em andamento',
            self::Finalizado => 'Finalizado',
            self::Cancelado => 'Cancelado',
        };
    }

    /** Status exibidos em "Gerenciar pedidos". */
    public static function emAberto(): array
    {
        return [self::Pendente, self::EmAndamento];
    }
}
