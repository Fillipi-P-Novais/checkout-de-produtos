<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastro_devolve_token_e_nao_devolve_senha(): void
    {
        $resposta = $this->postJson('/api/cadastro', [
            'nome' => 'Ana Souza',
            'email' => 'Ana@Example.com',
            'senha' => 'senha-segura',
            'senha_confirmation' => 'senha-segura',
        ]);

        $resposta->assertCreated()
            ->assertJsonPath('tipo', 'Bearer')
            ->assertJsonPath('usuario.nome', 'Ana Souza')
            ->assertJsonPath('usuario.email', 'ana@example.com');

        $this->assertNotEmpty($resposta->json('token'));
        $this->assertStringNotContainsString('senha-segura', $resposta->getContent());
        $this->assertDatabaseMissing('users', ['password' => 'senha-segura']);
    }

    public function test_email_repetido_falha(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/cadastro', [
            'nome' => 'Ana Souza',
            'email' => 'ana@example.com',
            'senha' => 'senha-segura',
            'senha_confirmation' => 'senha-segura',
        ])->assertStatus(422)->assertJsonPath('erros.email.0', 'Este e-mail já está cadastrado.');
    }

    public function test_credencial_invalida_usa_a_mesma_mensagem(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'senha-segura',
        ]);

        $this->postJson('/api/entrar', [
            'email' => 'ana@example.com',
            'senha' => 'errada-demais',
        ])->assertUnauthorized()->assertJsonPath('mensagem', 'Credenciais inválidas.');

        $this->postJson('/api/entrar', [
            'email' => 'nao-existe@example.com',
            'senha' => 'senha-segura',
        ])->assertUnauthorized()->assertJsonPath('mensagem', 'Credenciais inválidas.');
    }

    public function test_muitas_tentativas_de_entrada_respondem_429(): void
    {
        for ($tentativa = 0; $tentativa < 10; $tentativa++) {
            $this->postJson('/api/entrar', [
                'email' => 'ana@example.com',
                'senha' => 'senha-segura',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/entrar', [
            'email' => 'ana@example.com',
            'senha' => 'senha-segura',
        ])->assertStatus(429)->assertJsonPath('mensagem', 'Muitas tentativas. Aguarde um minuto e tente de novo.');
    }

    public function test_entrar_e_sair_revoga_o_token(): void
    {
        User::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'senha-segura',
        ]);

        $token = $this->postJson('/api/entrar', [
            'email' => 'ana@example.com',
            'senha' => 'senha-segura',
        ])->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/sair')
            ->assertOk()
            ->assertJsonPath('mensagem', 'Sessão encerrada.');

        $this->assertSame(0, User::query()->first()->tokens()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/pagamentos')->assertUnauthorized();
    }
}
