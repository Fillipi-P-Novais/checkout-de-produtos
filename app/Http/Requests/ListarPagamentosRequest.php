<?php

namespace App\Http\Requests;

use App\Enums\StatusPagamento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarPagamentosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::in(array_column(StatusPagamento::cases(), 'value'))],
            'metodo' => ['sometimes', 'string', Rule::in(['pix'])],
            'de' => ['sometimes', 'date'],
            'ate' => ['sometimes', 'date', Rule::when($this->filled('de'), 'after_or_equal:de')],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Status inválido.',
            'metodo.in' => 'Método inválido.',
            'de.date' => 'Informe uma data inicial válida.',
            'ate.date' => 'Informe uma data final válida.',
            'ate.after_or_equal' => 'A data final não pode ser anterior à data inicial.',
        ];
    }
}
