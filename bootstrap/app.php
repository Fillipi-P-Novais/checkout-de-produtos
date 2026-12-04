<?php

use App\Exceptions\GatewayIndisponivelException;
use App\Exceptions\TransicaoInvalidaException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $json = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($json);

        $exceptions->render(function (ValidationException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json([
                    'mensagem' => 'Os dados enviados são inválidos.',
                    'erros' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json([
                    'mensagem' => 'Autenticação necessária.',
                ], 401);
            }
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json([
                    'mensagem' => 'Registro não encontrado.',
                ], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json([
                    'mensagem' => 'Registro não encontrado.',
                ], 404);
            }
        });

        $exceptions->render(function (TransicaoInvalidaException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json([
                    'mensagem' => 'Esta mudança de status não é permitida.',
                ], 409);
            }
        });

        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json([
                    'mensagem' => 'Muitas tentativas. Aguarde um minuto e tente de novo.',
                ], 429);
            }
        });

        $exceptions->render(function (GatewayIndisponivelException $e, Request $request) use ($json) {
            if ($json($request)) {
                return response()->json([
                    'mensagem' => 'Não foi possível concluir o pagamento. Tente novamente.',
                ], 502);
            }
        });
    })->create();
