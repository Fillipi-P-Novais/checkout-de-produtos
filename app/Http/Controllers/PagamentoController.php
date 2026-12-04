<?php

namespace App\Http\Controllers;

use App\Http\Requests\CriarPagamentoRequest;
use App\Http\Requests\ListarPagamentosRequest;
use App\Http\Resources\PagamentoResource;
use App\Models\User;
use App\Services\PagamentoService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class PagamentoController extends Controller
{
    public function __construct(private PagamentoService $pagamentos) {}

    #[OA\Get(
        path: '/api/pagamentos',
        operationId: 'listarPagamentos',
        summary: 'Lista os pagamentos do usuário autenticado',
        security: [['bearer' => []]],
        tags: ['Pagamentos'],
        parameters: [
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'pendente, aprovado, recusado, falhou, cancelado ou estornado', schema: new OA\Schema(type: 'string', example: 'pendente')),
            new OA\Parameter(name: 'metodo', in: 'query', required: false, description: 'Somente pix', schema: new OA\Schema(type: 'string', example: 'pix')),
            new OA\Parameter(name: 'de', in: 'query', required: false, description: 'Data inicial (AAAA-MM-DD)', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-12-01')),
            new OA\Parameter(name: 'ate', in: 'query', required: false, description: 'Data final (AAAA-MM-DD)', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-12-04')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Página de pagamentos', content: new OA\JsonContent(ref: '#/components/schemas/ListaPagamentos')),
            new OA\Response(response: 401, description: 'Autenticação necessária', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 422, description: 'Filtro inválido', content: new OA\JsonContent(ref: '#/components/schemas/ErrosValidacao')),
        ]
    )]
    public function listar(ListarPagamentosRequest $request): JsonResponse
    {
        $pagina = $this->pagamentos->listar($this->usuario($request), $request->validated());

        return response()->json([
            'dados' => PagamentoResource::collection($pagina->items())->resolve(),
            'pagina' => $pagina->currentPage(),
            'por_pagina' => $pagina->perPage(),
            'total' => $pagina->total(),
        ]);
    }

    #[OA\Post(
        path: '/api/pagamentos',
        operationId: 'criarPagamento',
        summary: 'Cria um pagamento Pix a partir de um produto',
        description: 'O valor é calculado no servidor: preço do produto vezes a quantidade. O corpo não aceita valor.',
        security: [['bearer' => []]],
        tags: ['Pagamentos'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/CriarPagamento')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Pagamento criado', content: new OA\JsonContent(ref: '#/components/schemas/Pagamento')),
            new OA\Response(response: 401, description: 'Autenticação necessária', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 404, description: 'Produto não encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 422, description: 'Dados inválidos', content: new OA\JsonContent(ref: '#/components/schemas/ErrosValidacao')),
            new OA\Response(response: 502, description: 'Gateway indisponível', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function criar(CriarPagamentoRequest $request): JsonResponse
    {
        $pagamento = $this->pagamentos->criar($this->usuario($request), $request->validated());

        return (new PagamentoResource($pagamento))->response()->setStatusCode(201);
    }

    #[OA\Get(
        path: '/api/pagamentos/{pagamento}',
        operationId: 'mostrarPagamento',
        summary: 'Consulta um pagamento do usuário autenticado',
        security: [['bearer' => []]],
        tags: ['Pagamentos'],
        parameters: [
            new OA\Parameter(name: 'pagamento', in: 'path', required: true, description: 'ID do pagamento', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Pagamento encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Pagamento')),
            new OA\Response(response: 401, description: 'Autenticação necessária', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 404, description: 'Pagamento não encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function mostrar(Request $request, int $pagamento): PagamentoResource
    {
        return new PagamentoResource($this->pagamentos->buscar($this->usuario($request), $pagamento));
    }

    #[OA\Post(
        path: '/api/pagamentos/{pagamento}/confirmar',
        operationId: 'confirmarPagamento',
        summary: 'Confirma um pagamento pendente',
        security: [['bearer' => []]],
        tags: ['Pagamentos'],
        parameters: [
            new OA\Parameter(name: 'pagamento', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Pagamento aprovado', content: new OA\JsonContent(ref: '#/components/schemas/Pagamento')),
            new OA\Response(response: 401, description: 'Autenticação necessária', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 404, description: 'Pagamento não encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 409, description: 'Transição não permitida', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 502, description: 'Gateway indisponível', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function confirmar(Request $request, int $pagamento): PagamentoResource
    {
        $registro = $this->pagamentos->buscar($this->usuario($request), $pagamento);

        return new PagamentoResource($this->pagamentos->confirmar($registro));
    }

    #[OA\Post(
        path: '/api/pagamentos/{pagamento}/cancelar',
        operationId: 'cancelarPagamento',
        summary: 'Cancela um pagamento pendente',
        security: [['bearer' => []]],
        tags: ['Pagamentos'],
        parameters: [
            new OA\Parameter(name: 'pagamento', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Pagamento cancelado', content: new OA\JsonContent(ref: '#/components/schemas/Pagamento')),
            new OA\Response(response: 401, description: 'Autenticação necessária', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 404, description: 'Pagamento não encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 409, description: 'Transição não permitida', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 502, description: 'Gateway indisponível', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function cancelar(Request $request, int $pagamento): PagamentoResource
    {
        $registro = $this->pagamentos->buscar($this->usuario($request), $pagamento);

        return new PagamentoResource($this->pagamentos->cancelar($registro));
    }

    #[OA\Post(
        path: '/api/pagamentos/{pagamento}/estornar',
        operationId: 'estornarPagamento',
        summary: 'Estorna um pagamento aprovado',
        security: [['bearer' => []]],
        tags: ['Pagamentos'],
        parameters: [
            new OA\Parameter(name: 'pagamento', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Pagamento estornado', content: new OA\JsonContent(ref: '#/components/schemas/Pagamento')),
            new OA\Response(response: 401, description: 'Autenticação necessária', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 404, description: 'Pagamento não encontrado', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 409, description: 'Transição não permitida', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 502, description: 'Gateway indisponível', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function estornar(Request $request, int $pagamento): PagamentoResource
    {
        $registro = $this->pagamentos->buscar($this->usuario($request), $pagamento);

        return new PagamentoResource($this->pagamentos->estornar($registro));
    }

    private function usuario(Request $request): User
    {
        $usuario = $request->user();

        if (! $usuario instanceof User) {
            throw new AuthenticationException;
        }

        return $usuario;
    }
}
