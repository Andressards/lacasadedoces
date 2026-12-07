<?php

return [

    // Número que recebe os pedidos pelo WhatsApp (somente dígitos, com DDI e DDD)
    'whatsapp' => env('LOJA_WHATSAPP', '5562993847722'),

    // Janela de horários aceita para entrega ou retirada
    'hora_abertura' => env('LOJA_HORA_ABERTURA', '08:00'),
    'hora_fechamento' => env('LOJA_HORA_FECHAMENTO', '20:00'),

    // Antecedência mínima de um pedido, em horas
    'antecedencia_horas' => (int) env('LOJA_ANTECEDENCIA_HORAS', 3),

    // Intervalo entre os horários oferecidos no checkout, em minutos
    'intervalo_horarios' => (int) env('LOJA_INTERVALO_HORARIOS', 60),

    // Dados exibidos no rodapé do catálogo (deixe vazio para ocultar)
    'cidade' => env('LOJA_CIDADE', 'Aparecida de Goiânia - GO'),
    'instagram' => env('LOJA_INSTAGRAM'),
    'email' => env('LOJA_EMAIL'),

];
