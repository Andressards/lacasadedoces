<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

// Cria um usuário do painel pelo terminal: php artisan usuario:criar
Artisan::command('usuario:criar', function () {
    $dados = [
        'name' => $this->ask('Nome'),
        'email' => $this->ask('Email'),
        'password' => $this->secret('Senha (mínimo 8 caracteres)'),
    ];

    $validador = Validator::make($dados, [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users',
        'password' => 'required|string|min:8',
    ]);

    if ($validador->fails()) {
        foreach ($validador->errors()->all() as $erro) {
            $this->error($erro);
        }

        return 1;
    }

    User::create([...$dados, 'password' => Hash::make($dados['password'])]);
    $this->info("Usuário {$dados['email']} criado.");

    return 0;
})->purpose('Cria um usuário com acesso ao painel');
