<?php

namespace App\Http\Controllers;

use App\Http\Requests\CadastroRequest;
use App\Http\Requests\EntrarRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

class AutenticacaoController extends Controller
{
    private static ?string $hashAusente = null;

    #[OA\Post(
        path: '/api/cadastro',
        operationId: 'cadastrar',
        summary: 'Cria uma conta e devolve um token',
        tags: ['Autenticação'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/Cadastro')
        ),
        responses: [
            new OA\Response(response: 201, description: 'Conta criada', content: new OA\JsonContent(ref: '#/components/schemas/Token')),
            new OA\Response(response: 422, description: 'Dados inválidos', content: new OA\JsonContent(ref: '#/components/schemas/ErrosValidacao')),
            new OA\Response(response: 429, description: 'Muitas tentativas', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function cadastrar(CadastroRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $usuario = User::query()->create([
            'name' => $dados['nome'],
            'email' => $dados['email'],
            'password' => $dados['senha'],
        ]);

        return response()->json($this->token($usuario), 201);
    }

    #[OA\Post(
        path: '/api/entrar',
        operationId: 'entrar',
        summary: 'Entra com e-mail e senha e devolve um token',
        tags: ['Autenticação'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/Entrar')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Autenticado', content: new OA\JsonContent(ref: '#/components/schemas/Token')),
            new OA\Response(response: 401, description: 'Credenciais inválidas', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 422, description: 'Dados inválidos', content: new OA\JsonContent(ref: '#/components/schemas/ErrosValidacao')),
            new OA\Response(response: 429, description: 'Muitas tentativas', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function entrar(EntrarRequest $request): JsonResponse
    {
        $dados = $request->validated();
        $usuario = User::query()->where('email', $dados['email'])->first();
        $senhaConfere = $this->senhaConfere($usuario, $dados['senha']);

        if (! $usuario instanceof User || ! $senhaConfere) {
            return response()->json(['mensagem' => 'Credenciais inválidas.'], 401);
        }

        return response()->json($this->token($usuario));
    }

    #[OA\Post(
        path: '/api/sair',
        operationId: 'sair',
        summary: 'Revoga o token atual',
        security: [['bearer' => []]],
        tags: ['Autenticação'],
        responses: [
            new OA\Response(response: 200, description: 'Token revogado', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
            new OA\Response(response: 401, description: 'Autenticação necessária', content: new OA\JsonContent(ref: '#/components/schemas/Mensagem')),
        ]
    )]
    public function sair(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['mensagem' => 'Sessão encerrada.']);
    }

    /**
     * @return array{token: string, tipo: string, usuario: array{id: int, nome: string, email: string}}
     */
    private function token(User $usuario): array
    {
        return [
            'token' => $usuario->createToken('api')->plainTextToken,
            'tipo' => 'Bearer',
            'usuario' => [
                'id' => $usuario->id,
                'nome' => $usuario->name,
                'email' => $usuario->email,
            ],
        ];
    }

    private function senhaConfere(?User $usuario, string $senha): bool
    {
        self::$hashAusente ??= Hash::make(Str::random(32));

        return Hash::check($senha, $usuario?->password ?? self::$hashAusente);
    }
}
