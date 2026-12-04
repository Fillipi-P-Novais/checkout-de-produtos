<?php

namespace Tests\Feature;

use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdutoTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_apenas_produtos_ativos(): void
    {
        $ativo = Produto::factory()->create(['nome' => 'Guia visível']);
        Produto::factory()->inativo()->create(['nome' => 'Guia oculto']);

        $resposta = $this->getJson('/api/produtos');

        $resposta->assertOk()
            ->assertJsonPath('dados.0.id', $ativo->id)
            ->assertJsonPath('dados.0.preco_centavos', 3990);

        $this->assertStringNotContainsString('Guia oculto', $resposta->getContent());
        $this->assertStringNotContainsString('"ativo"', $resposta->getContent());
    }

    public function test_produto_inativo_nao_aparece_na_consulta(): void
    {
        $produto = Produto::factory()->inativo()->create();

        $this->getJson('/api/produtos/'.$produto->id)->assertNotFound();
    }
}
