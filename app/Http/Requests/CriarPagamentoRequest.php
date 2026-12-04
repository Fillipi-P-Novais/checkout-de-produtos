<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CriarPagamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome_comprador')) {
            $this->merge([
                'nome_comprador' => trim((string) $this->input('nome_comprador')),
            ]);
        }

        if ($this->has('email_comprador')) {
            $this->merge([
                'email_comprador' => mb_strtolower(trim((string) $this->input('email_comprador'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'produto_id' => ['required', 'integer'],
            'quantidade' => ['required', 'integer', 'min:1', 'max:99'],
            'nome_comprador' => ['required', 'string', 'max:120'],
            'email_comprador' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'produto_id.required' => 'Informe o produto.',
            'produto_id.integer' => 'Informe um produto válido.',
            'quantidade.required' => 'Informe a quantidade.',
            'quantidade.integer' => 'A quantidade precisa ser um número inteiro.',
            'quantidade.min' => 'A quantidade mínima é 1.',
            'quantidade.max' => 'A quantidade máxima é 99.',
            'nome_comprador.required' => 'Informe o nome do comprador.',
            'email_comprador.required' => 'Informe o e-mail do comprador.',
            'email_comprador.email' => 'Informe um e-mail válido.',
        ];
    }
}
