<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProdutoResource;
use App\Models\Produto;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class ProdutoController extends Controller
{
    #[OA\Get(
        path: '/api/produtos',
        operationId: 'listarProdutos',
        summary: 'Lista os produtos ativos',
        tags: ['Produtos'],
        responses: [
            new OA\Response(response: 200, description: 'Produtos disponíveis', content: new OA\JsonContent(ref: '#/components/schemas/ListaProdutos')),
        ]
    )]
    public function listar(): JsonResponse
    {
        $produtos = Produto::query()
            ->where('ativo', true)
            ->orderBy('nome')
            ->get();

        return response()->json([
            'dados' => ProdutoResource::collection($produtos)->resolve(),
        ]);
    }

    #[OA\Get(
        path: '/api/produtos/{produto}',
        operationId: 'mostrarProduto',
        summary: 'Mostra um produto ativo',
        tags: ['Produtos'],
        parameters: [
            new OA\Parameter(name: 'produto', in: 'path', required: true, description: 'ID do produto', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Produto encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Produto')),
            new OA\Response(response: 404, description: 'Produto não encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function mostrar(int $produto): ProdutoResource
    {
        $registro = Produto::query()
            ->where('ativo', true)
            ->findOrFail($produto);

        return new ProdutoResource($registro);
    }
}
