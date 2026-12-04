<?php

namespace App\Services;

use App\Exceptions\GatewayIndisponivelException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClienteGateway
{
    /**
     * @return array{id: string, status: string, codigo_pix: ?string}
     */
    public function criar(int $valorCentavos, string $referencia): array
    {
        return $this->chamar('POST', '/payments', [
            'amount' => $valorCentavos / 100,
            'currency' => 'BRL',
            'method' => 'pix',
            'reference' => $referencia,
            'status' => 'pending',
        ]);
    }

    /**
     * @return array{id: string, status: string, codigo_pix: ?string}
     */
    public function aprovar(string $gatewayId): array
    {
        return $this->chamar('POST', $this->caminho($gatewayId, 'approve'), [
            'reason' => 'confirmacao',
        ]);
    }

    /**
     * @return array{id: string, status: string, codigo_pix: ?string}
     */
    public function cancelar(string $gatewayId): array
    {
        return $this->chamar('POST', $this->caminho($gatewayId, 'cancel'), [
            'reason' => 'cancelamento',
        ]);
    }

    /**
     * @return array{id: string, status: string, codigo_pix: ?string}
     */
    public function estornar(string $gatewayId): array
    {
        return $this->chamar('POST', $this->caminho($gatewayId, 'refund'), [
            'reason' => 'estorno',
        ]);
    }

    private function caminho(string $gatewayId, string $acao): string
    {
        $this->validarId($gatewayId);

        return '/payments/'.$gatewayId.'/'.$acao;
    }

    private function validarId(string $gatewayId): void
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,80}$/', $gatewayId)) {
            throw new GatewayIndisponivelException;
        }
    }

    /**
     * @param  array<string, mixed>  $corpo
     * @return array{id: string, status: string, codigo_pix: ?string}
     */
    private function chamar(string $verbo, string $caminho, array $corpo): array
    {
        $base = rtrim((string) config('services.gateway.url'), '/');
        $token = trim((string) config('services.gateway.token'));

        if ($base === '' || $token === '') {
            Log::warning('Gateway sem configuração.');

            throw new GatewayIndisponivelException;
        }

        try {
            $cliente = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('services.gateway.timeout', 10))
                ->connectTimeout(5);

            $resposta = match ($verbo) {
                'POST' => $cliente->post($base.$caminho, $corpo),
                default => throw new GatewayIndisponivelException,
            };
        } catch (ConnectionException) {
            Log::warning('Gateway sem resposta.', ['caminho' => $caminho]);

            throw new GatewayIndisponivelException;
        }

        if (! $resposta->successful()) {
            Log::warning('Gateway retornou erro.', [
                'caminho' => $caminho,
                'http' => $resposta->status(),
            ]);

            throw new GatewayIndisponivelException;
        }

        return $this->extrair($resposta);
    }

    /**
     * @return array{id: string, status: string, codigo_pix: ?string}
     */
    private function extrair(Response $resposta): array
    {
        $json = $resposta->json();

        if (! is_array($json) || ! is_string($json['id'] ?? null) || ! is_string($json['status'] ?? null)) {
            throw new GatewayIndisponivelException;
        }

        $this->validarId($json['id']);

        $codigo = $json['pix_code'] ?? null;

        return [
            'id' => $json['id'],
            'status' => $json['status'],
            'codigo_pix' => is_string($codigo) ? $codigo : null,
        ];
    }
}
