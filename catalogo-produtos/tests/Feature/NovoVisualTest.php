<?php

namespace Tests\Feature;

use App\Enums\StatusPedido;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Produtos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovoVisualTest extends TestCase
{
    use RefreshDatabase;

    private function produto(string $nome = 'Bolo', ?Categoria $categoria = null): Produtos
    {
        $categoria ??= Categoria::firstOrCreate(['nome' => 'Bolos']);

        return Produtos::create(['nome' => $nome, 'descricao' => 'x', 'preco' => 50, 'categoria_id' => $categoria->id]);
    }

    private function pedido(array $dados = []): Pedido
    {
        return Pedido::create([
            'nome_cliente' => 'Cliente', 'tipo_entrega' => 'retirada', 'data_entrega' => now()->addHours(5),
            'status' => StatusPedido::Pendente, 'itens_pedido' => [], ...$dados,
        ]);
    }

    public function test_checkout_aceita_dia_e_horario_separados(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);

        $this->post('/finalizar-pedido', [
            'nome_cliente' => 'Ana', 'telefone' => '62999990000', 'tipo_entrega' => 'retirada',
            'data' => today()->addDays(2)->toDateString(), 'horario' => '14:00',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(today()->addDays(2)->setTime(14, 0)->toDateTimeString(), Pedido::first()->data_entrega->toDateTimeString());
    }

    public function test_checkout_mostra_horarios_da_loja(): void
    {
        config(['loja.hora_abertura' => '09:00', 'loja.hora_fechamento' => '11:00', 'loja.intervalo_horarios' => 60]);
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);

        $this->get('/finalizar-pedido')->assertOk()
            ->assertSee('value="09:00"', false)->assertSee('value="11:00"', false)->assertDontSee('value="12:00"', false);
    }

    public function test_iniciar_preparo_move_para_em_andamento(): void
    {
        $pedido = $this->pedido();

        $this->actingAs(User::factory()->create())->patch("/pedidos/{$pedido->id}/iniciar")->assertRedirect();

        $this->assertSame(StatusPedido::EmAndamento, $pedido->fresh()->status);
    }

    public function test_quadro_separa_colunas_e_filtra_periodo(): void
    {
        $this->pedido(['nome_cliente' => 'Hoje Pendente', 'data_entrega' => now()->setTime(18, 0)]);
        $this->pedido(['nome_cliente' => 'Amanha Pendente', 'data_entrega' => now()->addDay()->setTime(10, 0)]);
        $this->pedido(['nome_cliente' => 'Em Preparo', 'status' => StatusPedido::EmAndamento]);
        $this->pedido(['nome_cliente' => 'Ja Finalizado', 'status' => StatusPedido::Finalizado]);
        $this->pedido(['nome_cliente' => 'Foi Cancelado', 'status' => StatusPedido::Cancelado]);

        $this->actingAs(User::factory()->create());

        $this->get('/pedidos/gerenciar')->assertOk()
            ->assertSee('Hoje Pendente')->assertSee('Amanha Pendente')->assertSee('Em Preparo')
            ->assertSee('Ja Finalizado')->assertDontSee('Foi Cancelado')
            ->assertSee('Iniciar preparo');

        $this->get('/pedidos/gerenciar?periodo=amanha')->assertOk()
            ->assertSee('Amanha Pendente')->assertDontSee('Hoje Pendente');
    }

    public function test_catalogo_filtra_por_categoria_e_mostra_preco_formatado(): void
    {
        $doces = Categoria::create(['nome' => 'Doces']);
        $this->produto('Bolo de Cenoura');
        $this->produto('Brigadeiro Gourmet', $doces);

        $this->get('/catalogo')->assertOk()->assertSee('Bolo de Cenoura')->assertSee('Brigadeiro Gourmet')->assertSee('R$ 50,00');
        $this->get("/catalogo?categoria={$doces->id}")->assertOk()->assertSee('Brigadeiro Gourmet')->assertDontSee('Bolo de Cenoura');
    }

    public function test_carrinho_mostra_contador_no_topo(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 3]);

        $this->get('/carrinho')->assertOk()->assertSee('contador-carrinho', false)->assertSee('R$ 150,00');
    }
}
