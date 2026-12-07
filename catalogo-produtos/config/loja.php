<?php

return [

    // Número que recebe os pedidos pelo WhatsApp (somente dígitos, com DDI e DDD)
    'whatsapp' => env('LOJA_WHATSAPP', '5562993847722'),

    // Janela de horários aceita para entrega ou retirada
    'hora_abertura' => env('LOJA_HORA_ABERTURA', '08:00'),
    'hora_fechamento' => env('LOJA_HORA_FECHAMENTO', '20:00'),

    // Antecedência mínima de um pedido, em horas
    'antecedencia_horas' => (int) env('LOJA_ANTECEDENCIA_HORAS', 3),

];
