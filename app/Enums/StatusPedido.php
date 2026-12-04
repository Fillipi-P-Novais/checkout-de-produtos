<?php

namespace App\Enums;

enum StatusPedido: string
{
    case AguardandoPagamento = 'aguardando_pagamento';
    case Pago = 'pago';
    case Cancelado = 'cancelado';
    case Estornado = 'estornado';
}
