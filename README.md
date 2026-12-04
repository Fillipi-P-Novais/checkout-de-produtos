# Checkout de produtos

API de checkout de produtos digitais. A pessoa se cadastra, escolhe um produto ativo e gera um pagamento Pix. O preço é calculado no servidor. A consulta e a mudança de status ficam restritas ao dono do pagamento.

O pagamento passa pelo gateway de testes do Juntos Se Faz. Esse gateway só simula a resposta e não guarda a transação. O registro fica no banco desta API.

## Tecnologias

- PHP 8.3 e Laravel 13
- Laravel Sanctum, para token de acesso
- SQLite
- L5-Swagger, em `/api/documentation`
- PHPUnit

A conta de usuário usa a tabela `users` do Laravel. O restante do domínio está em português: `produtos`, `pedidos` e `pagamentos`.

## Como rodar

Na pasta do projeto:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

No Linux ou macOS, troque `copy` por `cp`.

Crie uma conta em [gateway/conta](https://www.juntosefaz.com.br/gateway/conta) e coloque o token de staging em `GATEWAY_TOKEN`. Sem esse token, a criação do pagamento responde 502 e o registro local fica como `falhou`.

Swagger UI: [http://localhost:8000/api/documentation](http://localhost:8000/api/documentation)

No Swagger, chame `POST /api/cadastro` ou `POST /api/entrar`, copie só o `token` e cole em **Authorize**. O Swagger acrescenta o prefixo Bearer. Catálogo de produtos é público. Pagamento exige o token.

Testes:

```bash
php artisan test
```

## Variáveis de ambiente

O arquivo `.env.example` lista as variáveis. As que esta API usa de fato:

| Variável | Função |
| --- | --- |
| `APP_KEY` | Chave da aplicação, gerada por `php artisan key:generate` |
| `DB_CONNECTION` | `sqlite` no exemplo |
| `GATEWAY_BASE_URL` | Base do gateway. O padrão é o staging do Juntos Se Faz |
| `GATEWAY_TOKEN` | Token Bearer do gateway. Não commitar o valor |
| `GATEWAY_TIMEOUT` | Tempo máximo da chamada, em segundos |
| `SANCTUM_EXPIRATION` | Minutos até o token de acesso expirar. O padrão é 720 (12 horas) |

`/api/cadastro` e `/api/entrar` aceitam 10 tentativas por minuto.

## Fluxo do pagamento

1. `GET /api/produtos` lista só produtos ativos. O preço vem em centavos.
2. `POST /api/pagamentos` recebe produto, quantidade, nome e e-mail do comprador. O valor enviado pelo cliente é ignorado. A API multiplica `preco_centavos` pela quantidade.
3. A API grava o pedido e o pagamento e chama `POST /payments` no gateway, pedindo status `pending` e método `pix`.
4. Se o gateway responde, o pagamento fica `pendente` e a resposta traz `codigo_pix`. Esse código é simulado e não pode ser pago.
5. Se o gateway falha, o pagamento fica `falhou`, o pedido fica `cancelado` e a API responde 502, sem detalhe interno.
6. `POST /api/pagamentos/{id}/confirmar` só aceita `pendente` e passa o pagamento para `aprovado`. O pedido fica `pago`.
7. `POST /api/pagamentos/{id}/cancelar` só aceita `pendente`.
8. `POST /api/pagamentos/{id}/estornar` só aceita `aprovado`.
9. Qualquer outra troca de status responde 409.
10. `GET /api/pagamentos` e `GET /api/pagamentos/{id}` leem o banco local. Dá para filtrar por `status`, `metodo`, `de` e `ate`.

Status do pagamento: `pendente`, `aprovado`, `recusado`, `falhou`, `cancelado`, `estornado`.

Status do pedido: `aguardando_pagamento`, `pago`, `cancelado`, `estornado`.

## O que não entra na resposta

O id do gateway, o token e o JSON bruto da integração não saem na API. Cada usuário só acessa os próprios pagamentos. Pagamento de outra pessoa responde 404.

## Uso de inteligência artificial

Usei o Cursor para montar a estrutura da API, os contratos, a integração com o gateway e os testes, a partir do enunciado do desafio e do plano definido antes de codar. Revisei nomes, regras de status e o que a resposta pode ou não devolver. A validação foi `php artisan test`, cobrindo criação, preço calculado no servidor, produto inativo, falha e timeout do gateway, isolamento entre usuários e transições inválidas. Os commits foram feitos manualmente.
