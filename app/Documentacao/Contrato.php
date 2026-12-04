<?php

namespace App\Documentacao;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Checkout de produtos',
    description: 'API de checkout de produtos digitais. O pagamento é Pix, em ambiente de testes do gateway Juntos Se Faz. O valor é sempre calculado no servidor.'
)]
#[OA\Server(url: 'http://localhost:8000', description: 'Ambiente local')]
#[OA\SecurityScheme(
    securityScheme: 'bearer',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Token',
    description: 'Token retornado por /api/cadastro ou /api/entrar.'
)]
#[OA\Schema(
    schema: 'Mensagem',
    required: ['mensagem'],
    properties: [
        new OA\Property(property: 'mensagem', type: 'string', example: 'Autenticação necessária.'),
    ]
)]
#[OA\Schema(
    schema: 'ErrosValidacao',
    required: ['mensagem', 'erros'],
    properties: [
        new OA\Property(property: 'mensagem', type: 'string', example: 'Os dados enviados são inválidos.'),
        new OA\Property(property: 'erros', type: 'object', example: ['quantidade' => ['A quantidade mínima é 1.']]),
    ]
)]
#[OA\Schema(
    schema: 'Cadastro',
    required: ['nome', 'email', 'senha', 'senha_confirmation'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Ana Souza'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ana@example.com'),
        new OA\Property(property: 'senha', type: 'string', format: 'password', example: 'senha-segura'),
        new OA\Property(property: 'senha_confirmation', type: 'string', format: 'password', example: 'senha-segura'),
    ]
)]
#[OA\Schema(
    schema: 'Entrar',
    required: ['email', 'senha'],
    properties: [
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ana@example.com'),
        new OA\Property(property: 'senha', type: 'string', format: 'password', example: 'senha-segura'),
    ]
)]
#[OA\Schema(
    schema: 'Usuario',
    required: ['id', 'nome', 'email'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'Ana Souza'),
        new OA\Property(property: 'email', type: 'string', example: 'ana@example.com'),
    ]
)]
#[OA\Schema(
    schema: 'Token',
    required: ['token', 'tipo', 'usuario'],
    properties: [
        new OA\Property(property: 'token', type: 'string', example: '1|token-de-exemplo'),
        new OA\Property(property: 'tipo', type: 'string', example: 'Bearer'),
        new OA\Property(property: 'usuario', ref: '#/components/schemas/Usuario'),
    ]
)]
#[OA\Schema(
    schema: 'Produto',
    required: ['id', 'nome', 'descricao', 'preco_centavos', 'moeda'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'Guia de organização financeira'),
        new OA\Property(property: 'descricao', type: 'string', example: 'Passo a passo para organizar as contas do mês.'),
        new OA\Property(property: 'preco_centavos', type: 'integer', example: 3990),
        new OA\Property(property: 'moeda', type: 'string', example: 'BRL'),
    ]
)]
#[OA\Schema(
    schema: 'ListaProdutos',
    required: ['dados'],
    properties: [
        new OA\Property(
            property: 'dados',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/Produto')
        ),
    ]
)]
#[OA\Schema(
    schema: 'CriarPagamento',
    required: ['produto_id', 'quantidade', 'nome_comprador', 'email_comprador'],
    properties: [
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'integer', example: 1),
        new OA\Property(property: 'nome_comprador', type: 'string', example: 'Ana Souza'),
        new OA\Property(property: 'email_comprador', type: 'string', format: 'email', example: 'ana@example.com'),
    ]
)]
#[OA\Schema(
    schema: 'ProdutoDoPedido',
    required: ['id', 'nome'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'Guia de organização financeira'),
    ]
)]
#[OA\Schema(
    schema: 'Pedido',
    required: ['id', 'status', 'quantidade', 'valor_centavos', 'nome_comprador', 'email_comprador', 'produto'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 10),
        new OA\Property(property: 'status', type: 'string', example: 'aguardando_pagamento'),
        new OA\Property(property: 'quantidade', type: 'integer', example: 1),
        new OA\Property(property: 'valor_centavos', type: 'integer', example: 3990),
        new OA\Property(property: 'nome_comprador', type: 'string', example: 'Ana Souza'),
        new OA\Property(property: 'email_comprador', type: 'string', example: 'ana@example.com'),
        new OA\Property(property: 'produto', ref: '#/components/schemas/ProdutoDoPedido'),
    ]
)]
#[OA\Schema(
    schema: 'Pagamento',
    required: ['id', 'status', 'metodo', 'valor_centavos', 'moeda', 'referencia', 'criado_em', 'pedido'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 20),
        new OA\Property(property: 'status', type: 'string', example: 'pendente'),
        new OA\Property(property: 'metodo', type: 'string', example: 'pix'),
        new OA\Property(property: 'valor_centavos', type: 'integer', example: 3990),
        new OA\Property(property: 'moeda', type: 'string', example: 'BRL'),
        new OA\Property(property: 'codigo_pix', type: 'string', nullable: true, example: 'SIMULATED_PIX_NOT_PAYABLE_payments_abc'),
        new OA\Property(property: 'referencia', type: 'string', format: 'uuid', example: '6f1c2b3a-4d5e-6789-aaaa-bbbbccccdddd'),
        new OA\Property(property: 'criado_em', type: 'string', format: 'date-time', example: '2026-12-04T15:00:00+00:00'),
        new OA\Property(property: 'pedido', ref: '#/components/schemas/Pedido'),
    ]
)]
#[OA\Schema(
    schema: 'ListaPagamentos',
    required: ['dados', 'pagina', 'por_pagina', 'total'],
    properties: [
        new OA\Property(property: 'dados', type: 'array', items: new OA\Items(ref: '#/components/schemas/Pagamento')),
        new OA\Property(property: 'pagina', type: 'integer', example: 1),
        new OA\Property(property: 'por_pagina', type: 'integer', example: 15),
        new OA\Property(property: 'total', type: 'integer', example: 1),
    ]
)]
class Contrato {}
