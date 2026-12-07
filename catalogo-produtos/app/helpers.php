<?php

if (! function_exists('real')) {
    /** Formata um valor em reais: real(89.9) => "R$ 89,90". */
    function real($valor): string
    {
        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }
}

if (! function_exists('nome_curto_opcao')) {
    /** Remove a instrução entre parênteses do nome: "Sabores dos Doces (escolha 3)" => "Sabores dos Doces". */
    function nome_curto_opcao(string $nome): string
    {
        return trim(preg_replace('/\s*\(.*\)\s*$/', '', $nome)) ?: $nome;
    }
}

if (! function_exists('imagem_produto')) {
    /** URL da imagem de um produto, ou null quando ele não tem imagem. */
    function imagem_produto(?string $caminho): ?string
    {
        return $caminho ? asset('storage/'.$caminho) : null;
    }
}
