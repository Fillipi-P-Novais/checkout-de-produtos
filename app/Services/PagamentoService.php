<?php

namespace App\Services;

use App\Enums\StatusPagamento;
use App\Enums\StatusPedido;
use App\Exceptions\GatewayIndisponivelException;
use App\Exceptions\TransicaoInvalidaException;
use App\Models\Pagamento;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PagamentoService
{
    public function __construct(private ClienteGateway $gateway) {}

    /**
     * @param  array{produto_id: int, quantidade: int, nome_comprador: string, email_comprador: string}  $dados
     */
    public function criar(User $usuario, array $dados): Pagamento
    {
        $produto = Produto::query()
            ->where('ativo', true)
            ->where('preco_centavos', '>=', 1)
            ->find($dados['produto_id']);

        if (! $produto) {
            throw (new ModelNotFoundException)->setModel(Produto::class, [$dados['produto_id']]);
        }

        $quantidade = (int) $dados['quantidade'];
        $valor = $produto->preco_centavos * $quantidade;

        [$pedido, $pagamento] = DB::transaction(function () use ($usuario, $produto, $dados, $quantidade, $valor) {
            $pedido = Pedido::query()->create([
                'user_id' => $usuario->id,
                'produto_id' => $produto->id,
                'quantidade' => $quantidade,
                'nome_comprador' => $dados['nome_comprador'],
                'email_comprador' => $dados['email_comprador'],
                'valor_centavos' => $valor,
                'status' => StatusPedido::AguardandoPagamento,
            ]);

            $pagamento = Pagamento::query()->create([
                'pedido_id' => $pedido->id,
                'user_id' => $usuario->id,
                'metodo' => 'pix',
                'valor_centavos' => $valor,
                'moeda' => 'BRL',
                'status' => StatusPagamento::Pendente,
                'referencia' => (string) Str::uuid(),
            ]);

            return [$pedido, $pagamento];
        });

        try {
            $resposta = $this->gateway->criar($valor, $pagamento->referencia);
            $status = $this->traduzir($resposta['status']);
        } catch (GatewayIndisponivelException) {
            $this->marcarFalha($pedido, $pagamento);

            throw new GatewayIndisponivelException;
        }

        $pagamento->update([
            'gateway_id' => $resposta['id'],
            'codigo_pix' => $resposta['codigo_pix'],
            'status' => $status,
        ]);
        $this->refletirNoPedido($pedido, $status);

        return $pagamento->refresh()->load(['pedido.produto']);
    }

    /**
     * @param  array{status?: string, metodo?: string, de?: string, ate?: string}  $filtros
     */
    public function listar(User $usuario, array $filtros): LengthAwarePaginator
    {
        $consulta = Pagamento::query()
            ->with(['pedido.produto'])
            ->where('user_id', $usuario->id);

        if (! empty($filtros['status'])) {
            $consulta->where('status', $filtros['status']);
        }

        if (! empty($filtros['metodo'])) {
            $consulta->where('metodo', $filtros['metodo']);
        }

        if (! empty($filtros['de'])) {
            $consulta->whereDate('created_at', '>=', $filtros['de']);
        }

        if (! empty($filtros['ate'])) {
            $consulta->whereDate('created_at', '<=', $filtros['ate']);
        }

        return $consulta->latest('id')->paginate(15);
    }

    public function buscar(User $usuario, int $id): Pagamento
    {
        return Pagamento::query()
            ->with(['pedido.produto'])
            ->where('user_id', $usuario->id)
            ->findOrFail($id);
    }

    public function confirmar(Pagamento $pagamento): Pagamento
    {
        return $this->mudar(
            $pagamento,
            StatusPagamento::Pendente,
            fn (string $gatewayId) => $this->gateway->aprovar($gatewayId),
            'approved',
            StatusPagamento::Aprovado,
        );
    }

    public function cancelar(Pagamento $pagamento): Pagamento
    {
        return $this->mudar(
            $pagamento,
            StatusPagamento::Pendente,
            fn (string $gatewayId) => $this->gateway->cancelar($gatewayId),
            'cancelled',
            StatusPagamento::Cancelado,
        );
    }

    public function estornar(Pagamento $pagamento): Pagamento
    {
        return $this->mudar(
            $pagamento,
            StatusPagamento::Aprovado,
            fn (string $gatewayId) => $this->gateway->estornar($gatewayId),
            'refunded',
            StatusPagamento::Estornado,
        );
    }

    /**
     * @param  callable(string): array{id: string, status: string, codigo_pix: ?string}  $acao
     */
    private function mudar(
        Pagamento $pagamento,
        StatusPagamento $statusAtual,
        callable $acao,
        string $statusGateway,
        StatusPagamento $statusNovo,
    ): Pagamento {
        if ($pagamento->status !== $statusAtual) {
            throw new TransicaoInvalidaException;
        }

        if ($pagamento->gateway_id === null) {
            throw new GatewayIndisponivelException;
        }

        $resposta = $acao($pagamento->gateway_id);

        if ($resposta['status'] !== $statusGateway) {
            throw new GatewayIndisponivelException;
        }

        $pagamento->update(['status' => $statusNovo]);
        $this->refletirNoPedido($pagamento->pedido, $statusNovo);

        return $pagamento->refresh()->load(['pedido.produto']);
    }

    private function traduzir(string $status): StatusPagamento
    {
        return match ($status) {
            'pending' => StatusPagamento::Pendente,
            'approved' => StatusPagamento::Aprovado,
            'declined' => StatusPagamento::Recusado,
            'failed' => StatusPagamento::Falhou,
            'cancelled' => StatusPagamento::Cancelado,
            'refunded' => StatusPagamento::Estornado,
            default => throw new GatewayIndisponivelException,
        };
    }

    private function marcarFalha(Pedido $pedido, Pagamento $pagamento): void
    {
        $pagamento->update(['status' => StatusPagamento::Falhou]);
        $pedido->update(['status' => StatusPedido::Cancelado]);
    }

    private function refletirNoPedido(Pedido $pedido, StatusPagamento $status): void
    {
        $novo = match ($status) {
            StatusPagamento::Aprovado => StatusPedido::Pago,
            StatusPagamento::Estornado => StatusPedido::Estornado,
            StatusPagamento::Cancelado, StatusPagamento::Recusado, StatusPagamento::Falhou => StatusPedido::Cancelado,
            StatusPagamento::Pendente => StatusPedido::AguardandoPagamento,
        };

        $pedido->update(['status' => $novo]);
    }
}
