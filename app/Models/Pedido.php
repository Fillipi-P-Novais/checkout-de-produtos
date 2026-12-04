<?php

namespace App\Models;

use App\Enums\StatusPedido;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'produto_id',
    'quantidade',
    'nome_comprador',
    'email_comprador',
    'valor_centavos',
    'status',
])]
class Pedido extends Model
{
    protected function casts(): array
    {
        return [
            'quantidade' => 'integer',
            'valor_centavos' => 'integer',
            'status' => StatusPedido::class,
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function pagamento(): HasOne
    {
        return $this->hasOne(Pagamento::class);
    }
}
