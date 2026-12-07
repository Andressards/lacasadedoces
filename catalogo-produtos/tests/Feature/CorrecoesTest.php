<?php

namespace Tests\Feature;

use App\Enums\StatusPedido;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\PedidoItemConfiguracao;
use App\Models\ProdutoConfiguracao;
use App\Models\ProdutoOpcao;
use App\Models\Produtos;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Um teste por item corrigido do relatório (bugs 1 a 15 e S1 a S8).
 */
class CorrecoesTest extends TestCase
{
    use RefreshDatabase;

    private Categoria $categoria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->categoria = Categoria::create(['nome' => 'Bolos']);
    }

    // ----------------------------------------------------------------- apoio

    private function produto(array $dados = []): Produtos
    {
        return Produtos::create([
            'nome' => 'Bolo', 'descricao' => 'x', 'preco' => 50,
            'categoria_id' => $this->categoria->id, ...$dados,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create();
    }

    /** Envia o formulário de opção como o navegador envia: campos ocultos vazios. */
    private function formOpcao(array $extra = []): array
    {
        return array_merge([
            'categoria' => 'bolo', 'nome' => 'Massa', 'tipo' => 'selecao_unica',
            'quantidade_minima' => '', 'quantidade_maxima' => '', 'quantidade_fixa' => '',
            'obrigatorio' => '1',
            'configuracoes' => [
                ['valor' => 'Chocolate', 'descricao' => '', 'preco_adicional' => ''],
                ['valor' => 'Morango', 'descricao' => '', 'preco_adicional' => '10'],
            ],
        ], $extra);
    }

    private function opcao(Produtos $produto, array $extra = []): ProdutoOpcao
    {
        $this->actingAs($this->admin())
            ->post("/produtos/{$produto->id}/configuracoes", $this->formOpcao($extra))
            ->assertSessionHasNoErrors();
        auth()->logout();

        return ProdutoOpcao::with('configuracoes')->latest('id')->firstOrFail();
    }

    private function checkout(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/finalizar-pedido', array_merge([
            'nome_cliente' => 'Cliente', 'telefone' => '62999999999', 'tipo_entrega' => 'retirada',
            'data_entrega' => now()->addDays(2)->setTime(14, 0)->format('Y-m-d\TH:i'),
        ], $extra));
    }

    // ------------------------------------------------------------- segurança

    public function test_s1_cadastro_publico_fechado_e_admin_cria_usuario_sem_trocar_de_conta(): void
    {
        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.test', 'password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertRedirect('/login');
        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);

        $admin = $this->admin();
        $this->actingAs($admin)->post('/register', ['name' => 'Y', 'email' => 'y@example.test', 'password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'y@example.test']);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_s2_acoes_que_alteram_dados_nao_aceitam_get(): void
    {
        $produto = $this->produto();
        $this->actingAs($this->admin());

        $this->get("/produtos/{$produto->id}/toggle-status")->assertStatus(405);
        $this->patch("/produtos/{$produto->id}/toggle-status")->assertRedirect();
        $this->assertFalse($produto->fresh()->ativo);
    }

    public function test_s3_foto_de_inspiracao_precisa_ser_imagem(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);

        $this->checkout(['foto_inspiracao' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors('foto_inspiracao');
        $this->assertSame(0, Pedido::count());
    }

    public function test_s4_opcao_de_outro_produto_e_recusada(): void
    {
        $bolo = $this->produto();
        $doce = $this->produto(['nome' => 'Doce']);
        $opcaoBolo = $this->opcao($bolo);
        $opcaoDoce = $this->opcao($doce, ['configuracoes' => [['valor' => 'Ouro', 'preco_adicional' => '500']]]);

        $this->post('/catalogo/adicionar-carrinho', [
            'produto_id' => $bolo->id, 'quantidade' => 1,
            'opcoes' => [$opcaoBolo->id => $opcaoDoce->configuracoes[0]->id],
        ])->assertSessionHasErrors("opcoes.{$opcaoBolo->id}");
    }

    public function test_s5_login_bloqueia_apos_cinco_tentativas(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => 'a@example.test', 'password' => 'errada']);
        }
        $this->post('/login', ['email' => 'a@example.test', 'password' => 'errada'])->assertStatus(429);
    }

    public function test_s8_whatsapp_vem_da_configuracao(): void
    {
        config(['loja.whatsapp' => '5511900000000']);
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);

        $this->assertStringStartsWith('https://wa.me/5511900000000?text=', $this->checkout()->headers->get('Location'));
    }

    // ------------------------------------------------------------ graves

    public function test_bug1_formulario_de_opcoes_aceita_envio_normal_e_checkbox(): void
    {
        $produto = $this->produto();

        $opcao = $this->opcao($produto);
        $this->assertTrue($opcao->obrigatorio);
        $this->assertCount(2, $opcao->configuracoes);

        $opcional = $this->opcao($produto, ['nome' => 'Cobertura', 'obrigatorio' => '0']);
        $this->assertFalse($opcional->obrigatorio);
    }

    public function test_bug2_editar_opcao_preserva_escolhas_dos_pedidos(): void
    {
        $produto = $this->produto();
        $opcao = $this->opcao($produto);
        [$chocolate, $morango] = $opcao->configuracoes->sortBy('ordem')->values()->all();

        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1, 'opcoes' => [$opcao->id => $morango->id]]);
        $this->checkout();
        $this->assertSame(1, PedidoItemConfiguracao::count());

        // Renomeia Chocolate e retira Morango, que já está em um pedido
        $this->actingAs($this->admin())->put("/produtos/{$produto->id}/configuracoes/{$opcao->id}", $this->formOpcao([
            'nome' => 'Massa do bolo',
            'configuracoes' => [['id' => $chocolate->id, 'valor' => 'Chocolate belga', 'preco_adicional' => '5']],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, PedidoItemConfiguracao::count(), 'a escolha do pedido antigo continua lá');
        $this->assertSame('Chocolate belga', $chocolate->fresh()->valor, 'o valor foi atualizado pelo id');
        $this->assertFalse($morango->fresh()->ativo, 'valor usado em pedido é desativado, não excluído');
    }

    public function test_bug2_excluir_opcao_usada_em_pedido_apenas_desativa(): void
    {
        $produto = $this->produto();
        $opcao = $this->opcao($produto);
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1, 'opcoes' => [$opcao->id => $opcao->configuracoes[0]->id]]);
        $this->checkout();

        $this->actingAs($this->admin())->delete("/produtos/{$produto->id}/configuracoes/{$opcao->id}");

        $this->assertFalse($opcao->fresh()->ativo);
        $this->assertSame(1, PedidoItemConfiguracao::count());
        auth()->logout();
        $this->get("/catalogo/{$produto->id}")->assertOk()->assertDontSee('Morango');
    }

    public function test_bug3_produto_com_quantidade_fixa_entra_no_carrinho(): void
    {
        $produto = $this->produto();
        $this->opcao($produto, ['tipo' => 'quantidade_fixa', 'quantidade_fixa' => '5']);

        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1])
            ->assertSessionHasNoErrors();
        $this->assertCount(1, session('carrinho'));
    }

    public function test_bug4_cep_e_salvo_e_vai_na_mensagem(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);

        $resposta = $this->checkout([
            'tipo_entrega' => 'entrega', 'rua' => 'Rua 1', 'bairro' => 'Centro', 'numero' => '10', 'cep' => '74000-000',
        ])->assertSessionHasNoErrors();

        $this->assertSame('74000-000', Pedido::first()->cep);
        $this->assertStringContainsString(rawurlencode('CEP: 74000-000'), $resposta->headers->get('Location'));
    }

    public function test_bug5_banco_recusa_excluir_produto_com_pedidos(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);
        $this->checkout();

        $this->expectException(QueryException::class);
        $produto->delete();
    }

    // ------------------------------------------------------------ médios

    public function test_bug7_produto_inativo_ou_de_categoria_inativa_nao_abre(): void
    {
        $inativo = $this->produto(['ativo' => false]);
        $this->get("/catalogo/{$inativo->id}")->assertNotFound();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $inativo->id, 'quantidade' => 1]);
        $this->assertEmpty(session('carrinho', []));

        $ativo = $this->produto();
        $this->categoria->forceFill(['ativo' => false])->save();
        $this->get("/catalogo/{$ativo->id}")->assertNotFound();
    }

    public function test_bug8_preco_adicional_negativo_e_recusado(): void
    {
        $produto = $this->produto();
        $this->actingAs($this->admin())
            ->post("/produtos/{$produto->id}/configuracoes", $this->formOpcao([
                'configuracoes' => [['valor' => 'Topo', 'preco_adicional' => '-45']],
            ]))->assertSessionHasErrors('configuracoes.0.preco_adicional');
    }

    public function test_bug9_maximo_e_conferido_ao_editar_item_do_carrinho(): void
    {
        $produto = $this->produto();
        $opcao = $this->opcao($produto, [
            'nome' => 'Docinhos', 'tipo' => 'selecao_multipla', 'quantidade_minima' => '1', 'quantidade_maxima' => '1',
        ]);
        $ids = $opcao->configuracoes->pluck('id')->all();

        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1, 'opcoes' => [$opcao->id => [$ids[0]]]]);
        $chave = array_key_first(session('carrinho'));

        $this->post("/carrinho/atualizar-configuracao/{$chave}", ['quantidade' => 1, 'opcoes' => [$opcao->id => $ids]])
            ->assertSessionHasErrors("opcoes.{$opcao->id}");
    }

    public function test_bug10_pedido_usa_preco_atual_e_nao_o_da_sessao(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 2]);
        $produto->update(['preco' => 80]);

        $this->checkout();

        $this->assertEquals(160, Pedido::first()->total);
    }

    public function test_bug11_mesmo_item_soma_quantidade(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 2]);
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);

        $this->assertSame(3, array_values(session('carrinho'))[0]['quantidade']);
    }

    public function test_bug12_editar_pedido_atualiza_resumo_e_total(): void
    {
        $produto = $this->produto();
        $outro = $this->produto(['nome' => 'Torta', 'preco' => 30]);
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);
        $this->checkout();
        $pedido = Pedido::first();
        $item = $pedido->itens()->first();

        $this->actingAs($this->admin())->post("/pedidos/{$pedido->id}/atualizar", [
            'nome_cliente' => 'Cliente', 'tipo_entrega' => 'retirada',
            'data_entrega' => now()->addDay()->format('Y-m-d\TH:i'),
            'itens' => [
                ['id' => $item->id, 'produto_id' => $produto->id, 'quantidade' => 2],
                ['produto_id' => $outro->id, 'quantidade' => 1],
            ],
        ])->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertEquals(130, $pedido->total);
        $this->assertSame(['Bolo', 'Torta'], array_column($pedido->itens_pedido, 'produto'));
    }

    public function test_editar_pedido_nao_altera_item_de_outro_pedido(): void
    {
        $produto = $this->produto();
        foreach ([1, 2] as $_) {
            $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);
            $this->checkout();
        }
        [$pedidoA, $pedidoB] = Pedido::orderBy('id')->get()->all();
        $itemDeB = $pedidoB->itens()->first();

        $this->actingAs($this->admin())->post("/pedidos/{$pedidoA->id}/atualizar", [
            'nome_cliente' => 'Cliente', 'tipo_entrega' => 'retirada',
            'data_entrega' => now()->addDay()->format('Y-m-d\TH:i'),
            'itens' => [['id' => $itemDeB->id, 'produto_id' => $produto->id, 'quantidade' => 9]],
        ])->assertNotFound();

        $this->assertSame(1, $itemDeB->fresh()->quantidade);
    }

    public function test_bug13_pedido_manual_guarda_entrega_e_endereco(): void
    {
        $produto = $this->produto();
        $this->actingAs($this->admin())->post('/pedidos/criar', [
            'nome_cliente' => 'Cliente', 'data_entrega' => now()->addDay()->format('Y-m-d\TH:i'),
            'tipo_entrega' => 'entrega', 'rua' => 'Rua 2', 'bairro' => 'Setor Sul', 'numero' => '5', 'cep' => '74000000',
            'itens' => [['produto_id' => $produto->id, 'quantidade' => 2]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('pedidos.gerenciar'));

        $pedido = Pedido::first();
        $this->assertSame('entrega', $pedido->tipo_entrega);
        $this->assertSame('Rua 2', $pedido->rua);
        $this->assertEquals(100, $pedido->total);
    }

    public function test_bug13_pedido_manual_com_opcoes_abre_a_edicao(): void
    {
        $produto = $this->produto();
        $this->opcao($produto);

        $this->actingAs($this->admin())->post('/pedidos/criar', [
            'nome_cliente' => 'Cliente', 'data_entrega' => now()->addDay()->format('Y-m-d\TH:i'),
            'tipo_entrega' => 'retirada', 'itens' => [['produto_id' => $produto->id, 'quantidade' => 1]],
        ])->assertRedirect(route('pedidos.edit', Pedido::first()->id));
    }

    public function test_bug14_busca_de_pedidos_filtra_por_cliente(): void
    {
        $produto = $this->produto();
        foreach (['Ana', 'Bruno'] as $nome) {
            $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);
            $this->checkout(['nome_cliente' => $nome]);
        }

        $this->actingAs($this->admin())->get('/pedidos/gerenciar?search=Ana')
            ->assertSee('Ana')->assertDontSee('Bruno');
    }

    public function test_bug15_horario_fora_do_funcionamento_e_recusado(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);

        $this->checkout(['data_entrega' => now()->addDays(2)->setTime(3, 0)->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('data_entrega');
        $this->checkout(['data_entrega' => now()->addDays(2)->setTime(21, 0)->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('data_entrega');
    }

    // ----------------------------------------------------------- pequenos

    public function test_status_padronizado_e_mensagem_de_finalizar_correta(): void
    {
        $produto = $this->produto();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1]);
        $this->checkout();
        $pedido = Pedido::first();
        $this->assertSame(StatusPedido::Pendente, $pedido->status);

        $this->actingAs($this->admin())->patch("/pedidos/{$pedido->id}/finalizar")
            ->assertSessionHas('msg', 'Pedido finalizado com sucesso!');
        $this->assertSame('finalizado', $pedido->fresh()->getRawOriginal('status'));

        $this->get('/pedidos/historico')->assertOk()->assertSee('Finalizado');
    }

    public function test_telas_do_painel_abrem(): void
    {
        $produto = $this->produto();
        $opcao = $this->opcao($produto);
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 1, 'opcoes' => [$opcao->id => $opcao->configuracoes[0]->id]]);
        $this->checkout();
        $pedido = Pedido::first();

        $this->actingAs($this->admin());
        foreach ([
            '/produtos', '/produtos/create', "/produtos/{$produto->id}/edit", '/categorias', '/categorias/create',
            '/produtos/configuracoes', "/produtos/{$produto->id}/configuracoes/create",
            "/produtos/{$produto->id}/configuracoes/{$opcao->id}/edit",
            '/pedidos/gerenciar', '/pedidos/historico', '/pedidos/criar', '/register',
            "/pedidos/{$pedido->id}/editar", "/pedidos/{$pedido->id}/imprimir",
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_erros_de_validacao_aparecem_no_painel(): void
    {
        $this->actingAs($this->admin())
            ->followingRedirects()
            ->from('/produtos/create')
            ->post('/produtos/store', ['nome' => ''])
            ->assertSee('alert-danger', false);
    }
}
