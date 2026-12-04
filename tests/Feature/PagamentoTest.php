<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PagamentoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gateway.url' => 'https://www.juntosefaz.com.br/gateway/api/v1',
            'services.gateway.token' => 'token-de-teste',
            'services.gateway.timeout' => 3,
        ]);

        Http::preventStrayRequests();
    }

    public function test_cria_pagamento_com_o_preco_do_servidor(): void
    {
        $this->fingirGateway();
        $produto = Produto::factory()->create(['preco_centavos' => 3990]);
        [, $token] = $this->autenticar();

        $resposta = $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produto->id,
            'quantidade' => 2,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
            'valor_centavos' => 1,
        ]);

        $resposta->assertCreated()
            ->assertJsonPath('status', 'pendente')
            ->assertJsonPath('metodo', 'pix')
            ->assertJsonPath('valor_centavos', 7980)
            ->assertJsonPath('codigo_pix', 'SIMULATED_PIX_NOT_PAYABLE_payments_abc')
            ->assertJsonPath('pedido.status', 'aguardando_pagamento')
            ->assertJsonPath('pedido.quantidade', 2);

        $this->assertStringNotContainsString('gateway_id', $resposta->getContent());
        $this->assertStringNotContainsString('"simulated"', $resposta->getContent());

        Http::assertSent(function ($requisicao) {
            return $requisicao->method() === 'POST'
                && str_ends_with($requisicao->url(), '/api/v1/payments')
                && $requisicao['amount'] == 79.8
                && $requisicao['currency'] === 'BRL'
                && $requisicao['method'] === 'pix'
                && $requisicao['status'] === 'pending'
                && $requisicao->hasHeader('Authorization', 'Bearer token-de-teste');
        });
    }

    public function test_rejeita_quantidade_invalida_sem_chamar_o_gateway(): void
    {
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();

        $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produto->id,
            'quantidade' => 0,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
        ])->assertStatus(422)->assertJsonPath('erros.quantidade.0', 'A quantidade mínima é 1.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('pagamentos', 0);
    }

    public function test_produto_inativo_nao_gera_pagamento(): void
    {
        $produto = Produto::factory()->inativo()->create();
        [, $token] = $this->autenticar();

        $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
        ])->assertNotFound();

        Http::assertNothingSent();
        $this->assertDatabaseCount('pagamentos', 0);
    }

    public function test_falha_do_gateway_grava_pagamento_como_falhou(): void
    {
        Http::fake([
            '*' => Http::response(['error' => 'invalid_token'], 401),
        ]);
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();

        $resposta = $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
        ]);

        $resposta->assertStatus(502)
            ->assertJsonPath('mensagem', 'Não foi possível concluir o pagamento. Tente novamente.');

        $this->assertStringNotContainsString('invalid_token', $resposta->getContent());
        $this->assertDatabaseHas('pagamentos', ['status' => 'falhou', 'codigo_pix' => null]);
        $this->assertDatabaseHas('pedidos', ['status' => 'cancelado']);
    }

    public function test_gateway_sem_resposta_nao_deixa_pagamento_pendente(): void
    {
        Http::fake(function () {
            throw new ConnectionException('tempo esgotado');
        });
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();

        $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
        ])->assertStatus(502);

        $this->assertDatabaseHas('pagamentos', ['status' => 'falhou']);
    }

    public function test_sem_token_do_gateway_nao_faz_chamada_externa(): void
    {
        config(['services.gateway.token' => '']);
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();

        $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
        ])->assertStatus(502);

        Http::assertNothingSent();
        $this->assertDatabaseHas('pagamentos', ['status' => 'falhou']);
    }

    public function test_usuario_nao_ve_pagamento_de_outro(): void
    {
        $this->fingirGateway();
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();
        [, $outroToken] = $this->autenticar();

        $id = $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
        ])->json('id');

        $this->app['auth']->forgetGuards();

        $this->withToken($outroToken)->getJson('/api/pagamentos/'.$id)->assertNotFound();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/pagamentos/'.$id)->assertOk()->assertJsonPath('id', $id);
    }

    public function test_confirma_cancela_e_estorna_respeitando_o_status(): void
    {
        $this->fingirGateway();
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();
        $id = $this->criar($token, $produto->id);

        $this->withToken($token)->postJson('/api/pagamentos/'.$id.'/estornar')
            ->assertStatus(409);

        $this->withToken($token)->postJson('/api/pagamentos/'.$id.'/confirmar')
            ->assertOk()
            ->assertJsonPath('status', 'aprovado')
            ->assertJsonPath('pedido.status', 'pago');

        $this->withToken($token)->postJson('/api/pagamentos/'.$id.'/confirmar')
            ->assertStatus(409);

        $this->withToken($token)->postJson('/api/pagamentos/'.$id.'/estornar')
            ->assertOk()
            ->assertJsonPath('status', 'estornado')
            ->assertJsonPath('pedido.status', 'estornado');
    }

    public function test_cancela_pagamento_pendente(): void
    {
        $this->fingirGateway();
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();
        $id = $this->criar($token, $produto->id);

        $this->withToken($token)->postJson('/api/pagamentos/'.$id.'/cancelar')
            ->assertOk()
            ->assertJsonPath('status', 'cancelado')
            ->assertJsonPath('pedido.status', 'cancelado');

        $this->withToken($token)->postJson('/api/pagamentos/'.$id.'/confirmar')
            ->assertStatus(409);
    }

    public function test_lista_somente_os_pagamentos_do_usuario_e_filtra_status(): void
    {
        $this->fingirGateway();
        $produto = Produto::factory()->create();
        [, $token] = $this->autenticar();
        $primeiro = $this->criar($token, $produto->id);
        $this->criar($token, $produto->id);
        $this->withToken($token)->postJson('/api/pagamentos/'.$primeiro.'/confirmar')->assertOk();

        $this->withToken($token)->getJson('/api/pagamentos?status=aprovado')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('dados.0.id', $primeiro)
            ->assertJsonPath('dados.0.status', 'aprovado');

        $this->withToken($token)->getJson('/api/pagamentos?status=inexistente')
            ->assertStatus(422);

        $this->withToken($token)->getJson('/api/pagamentos?ate=2026-12-04')
            ->assertOk();
    }

    public function test_listar_pagamentos_exige_autenticacao(): void
    {
        $this->getJson('/api/pagamentos')
            ->assertUnauthorized()
            ->assertJsonPath('mensagem', 'Autenticação necessária.');
    }

    private function criar(string $token, int $produtoId): int
    {
        return $this->withToken($token)->postJson('/api/pagamentos', [
            'produto_id' => $produtoId,
            'quantidade' => 1,
            'nome_comprador' => 'Ana Souza',
            'email_comprador' => 'ana@example.com',
        ])->assertCreated()->json('id');
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function autenticar(): array
    {
        $usuario = User::factory()->create();

        return [$usuario, $usuario->createToken('teste')->plainTextToken];
    }

    private function fingirGateway(): void
    {
        $base = 'https://www.juntosefaz.com.br/gateway/api/v1/payments';

        Http::fake([
            $base => Http::response([
                'id' => 'payments_abc',
                'status' => 'pending',
                'simulated' => true,
                'pix_code' => 'SIMULATED_PIX_NOT_PAYABLE_payments_abc',
            ], 201),
            $base.'/payments_abc/approve' => Http::response([
                'id' => 'payments_abc',
                'status' => 'approved',
            ], 200),
            $base.'/payments_abc/cancel' => Http::response([
                'id' => 'payments_abc',
                'status' => 'cancelled',
            ], 200),
            $base.'/payments_abc/refund' => Http::response([
                'id' => 'payments_abc',
                'status' => 'refunded',
            ], 200),
        ]);
    }
}
