<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Produtos;
use App\Models\User;
use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Cloudinary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FluxoPrincipalTest extends TestCase
{
    use RefreshDatabase;

    public function test_fluxo_completo_produto_catalogo_carrinho_pedido(): void
    {
        Storage::fake('public');

        // cadastro + login
        $this->post('/register', [
            'name' => 'Teste', 'email' => 'teste@example.test',
            'password' => 'senha-teste-123', 'password_confirmation' => 'senha-teste-123',
        ])->assertRedirect();
        $this->assertAuthenticated();

        // categoria
        $this->post('/categorias', ['nome' => 'Bolos'])->assertRedirect();
        $categoria = Categoria::firstOrFail();

        // produto com imagem
        $this->post('/produtos/store', [
            'nome' => 'Bolo de Chocolate', 'descricao' => 'Teste', 'preco' => '59.90',
            'categoria_id' => $categoria->id,
            'imagem' => UploadedFile::fake()->image('bolo.png'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $produto = Produtos::firstOrFail();
        Storage::disk('public')->assertExists($produto->imagem);

        // edição trocando a imagem: a antiga deve ser apagada do disco public
        $antiga = $produto->imagem;
        $this->put("/produtos/{$produto->id}", [
            'nome' => 'Bolo de Chocolate', 'descricao' => 'Teste', 'preco' => '60',
            'categoria_id' => $categoria->id,
            'imagem' => UploadedFile::fake()->image('novo.png'),
        ])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($antiga);
        Storage::disk('public')->assertExists($produto->fresh()->imagem);

        // páginas do painel
        foreach (['/produtos', '/categorias', '/pedidos/gerenciar', '/pedidos/historico', '/produtos/configuracoes', "/produtos/{$produto->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }

        // área pública: catálogo, carrinho, pedido
        $this->post('/logout');
        $this->get('/catalogo')->assertOk()->assertSee('Bolo de Chocolate');
        $this->get("/catalogo/{$produto->id}")->assertOk();
        $this->post('/catalogo/adicionar-carrinho', ['produto_id' => $produto->id, 'quantidade' => 2])
            ->assertSessionHasNoErrors();
        $this->get('/carrinho')->assertOk()->assertSee('Bolo de Chocolate');
        $this->get('/finalizar-pedido')->assertOk();

        $this->post('/finalizar-pedido', [
            'nome_cliente' => 'Cliente Teste', 'telefone' => '62999999999',
            'tipo_entrega' => 'retirada',
            'data_entrega' => now()->addDay()->setTime(14, 0)->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Pedido::count());
    }

    public function test_cloudinary_resolve_pelo_container(): void
    {
        config(['services.cloudinary.url' => 'cloudinary://key:secret@demo']);

        $this->assertInstanceOf(UploadApi::class, app(Cloudinary::class)->uploadApi());
    }
}
