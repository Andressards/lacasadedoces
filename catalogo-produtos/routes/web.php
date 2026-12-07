<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CategoriasController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\ProdutoConfiguracaoController;
use App\Http\Controllers\ProdutosController;
use Illuminate\Support\Facades\Route;

// Autenticação
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Painel administrativo
Route::middleware(['auth'])->group(function () {

    // Novos usuários do painel só podem ser criados por quem já está logado
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

    Route::get('/', [ProdutosController::class, 'create'])->name('produtos.create');
    Route::get('/produtos/create', [ProdutosController::class, 'create'])->name('produtos.produtos_create');
    Route::post('/produtos/store', [ProdutosController::class, 'storeProdutos'])->name('produtos.store');
    Route::get('/produtos/{id}/edit', [ProdutosController::class, 'edit'])->name('produtos.edit');
    Route::put('/produtos/{id}', [ProdutosController::class, 'update'])->name('produtos.update');
    Route::get('/produtos', [ProdutosController::class, 'index'])->name('produtos.index');
    Route::patch('/produtos/{id}/toggle-status', [ProdutosController::class, 'toggleStatus'])->name('produtos.toggleStatus');

    Route::get('/categorias/create', [CategoriasController::class, 'create'])->name('categorias.create');
    Route::post('/categorias', [CategoriasController::class, 'store'])->name('categorias.store');
    Route::get('/categorias/{id}/edit', [CategoriasController::class, 'edit'])->name('categorias.edit');
    Route::put('/categorias/{id}', [CategoriasController::class, 'update'])->name('categorias.update');
    Route::get('/categorias', [CategoriasController::class, 'index'])->name('categorias.index');
    Route::patch('/categorias/{id}/toggle-status', [CategoriasController::class, 'toggleStatus'])->name('categorias.toggleStatus');

    // Opções (configurações) de produtos
    Route::get('/produtos/configuracoes', [ProdutoConfiguracaoController::class, 'index'])->name('produtos.configuracoes.index');
    Route::get('/produtos/{produtoId}/configuracoes/create', [ProdutoConfiguracaoController::class, 'create'])->name('produtos.configuracoes.create');
    Route::post('/produtos/{produtoId}/configuracoes', [ProdutoConfiguracaoController::class, 'store'])->name('produtos.configuracoes.store');
    Route::get('/produtos/{produtoId}/configuracoes/{opcaoId}/edit', [ProdutoConfiguracaoController::class, 'edit'])->name('produtos.configuracoes.edit');
    Route::put('/produtos/{produtoId}/configuracoes/{opcaoId}', [ProdutoConfiguracaoController::class, 'update'])->name('produtos.configuracoes.update');
    Route::delete('/produtos/{produtoId}/configuracoes/{opcaoId}', [ProdutoConfiguracaoController::class, 'destroy'])->name('produtos.configuracoes.destroy');

    // Pedidos
    Route::patch('/pedidos/{id}/iniciar', [PedidoController::class, 'iniciar'])->name('pedidos.iniciar');
    Route::patch('/pedidos/{id}/cancelar', [PedidoController::class, 'cancelar'])->name('pedidos.cancelar');
    Route::patch('/pedidos/{id}/finalizar', [PedidoController::class, 'finalizar'])->name('pedidos.finalizar');
    Route::patch('/pedidos/{id}/ativar', [PedidoController::class, 'ativar'])->name('pedidos.ativar');
    Route::get('/pedidos/gerenciar', [PedidoController::class, 'gerenciar'])->name('pedidos.gerenciar');
    Route::get('/pedidos/{id}/editar', [PedidoController::class, 'editar'])->name('pedidos.edit');
    Route::get('/pedidos/{id}/imprimir', [PedidoController::class, 'imprimir'])->name('pedidos.imprimir');
    Route::post('/pedidos/{id}/atualizar', [PedidoController::class, 'atualizar'])->name('pedidos.atualizar');
    Route::get('/pedidos/historico', [PedidoController::class, 'historico'])->name('pedidos.historico');
    Route::get('/pedidos/criar', [PedidoController::class, 'formularioCriar'])->name('pedido.criar');
    Route::post('/pedidos/criar', [PedidoController::class, 'criarPedidos'])->name('pedidos.salvar');
});

// Área pública: catálogo, carrinho e checkout
Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/catalogo/{id}', [CatalogoController::class, 'show'])->name('catalogo.show');
Route::post('/catalogo/adicionar-carrinho', [CatalogoController::class, 'adicionarCarrinho'])->name('catalogo.adicionarCarrinho');
Route::get('/carrinho', [CatalogoController::class, 'exibirCarrinho'])->name('catalogo.carrinho');
Route::post('/carrinho/atualizar/{id}', [CatalogoController::class, 'atualizarCarrinho'])->name('carrinho.atualizar');
Route::delete('/carrinho/remover/{id}', [CatalogoController::class, 'removerDoCarrinho'])->name('carrinho.remover');
Route::get('/carrinho/editar-configuracao/{id}', [CatalogoController::class, 'editarConfiguracao'])->name('carrinho.editarConfiguracao');
Route::post('/carrinho/atualizar-configuracao/{id}', [CatalogoController::class, 'atualizarConfiguracao'])->name('carrinho.atualizarConfiguracao');

Route::get('/finalizar-pedido', [PedidoController::class, 'formularioPedido'])->name('pedido.formulario');
Route::post('/finalizar-pedido', [PedidoController::class, 'salvarPedido'])->middleware('throttle:10,1')->name('pedido.salvar');
