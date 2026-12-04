<?php

namespace Database\Seeders;

use App\Models\Produto;
use Illuminate\Database\Seeder;

class ProdutoSeeder extends Seeder
{
    public function run(): void
    {
        $produtos = [
            [
                'nome' => 'Guia de organização financeira',
                'descricao' => 'Passo a passo para organizar as contas do mês.',
                'preco_centavos' => 3990,
            ],
            [
                'nome' => 'Planilha de orçamento mensal',
                'descricao' => 'Arquivo digital para controlar entradas e saídas.',
                'preco_centavos' => 2490,
            ],
            [
                'nome' => 'Aula de introdução a APIs',
                'descricao' => 'Vídeo curto sobre requisição, resposta e status HTTP.',
                'preco_centavos' => 7990,
            ],
        ];

        foreach ($produtos as $produto) {
            Produto::query()->updateOrCreate(
                ['nome' => $produto['nome']],
                [
                    'descricao' => $produto['descricao'],
                    'preco_centavos' => $produto['preco_centavos'],
                    'moeda' => 'BRL',
                    'ativo' => true,
                ],
            );
        }
    }
}
