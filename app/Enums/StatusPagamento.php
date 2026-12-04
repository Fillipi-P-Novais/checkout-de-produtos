<?php

namespace App\Enums;

enum StatusPagamento: string
{
    case Pendente = 'pendente';
    case Aprovado = 'aprovado';
    case Recusado = 'recusado';
    case Falhou = 'falhou';
    case Cancelado = 'cancelado';
    case Estornado = 'estornado';
}
