<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PagamentoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'metodo' => $this->metodo,
            'valor_centavos' => $this->valor_centavos,
            'moeda' => $this->moeda,
            'codigo_pix' => $this->codigo_pix,
            'referencia' => $this->referencia,
            'criado_em' => $this->created_at?->toIso8601String(),
            'pedido' => [
                'id' => $this->pedido->id,
                'status' => $this->pedido->status->value,
                'quantidade' => $this->pedido->quantidade,
                'valor_centavos' => $this->pedido->valor_centavos,
                'nome_comprador' => $this->pedido->nome_comprador,
                'email_comprador' => $this->pedido->email_comprador,
                'produto' => [
                    'id' => $this->pedido->produto->id,
                    'nome' => $this->pedido->produto->nome,
                ],
            ],
        ];
    }
}
