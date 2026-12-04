<?php

use App\Http\Controllers\AutenticacaoController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\ProdutoController;
use Illuminate\Support\Facades\Route;

Route::post('/cadastro', [AutenticacaoController::class, 'cadastrar'])->middleware('throttle:10,1');
Route::post('/entrar', [AutenticacaoController::class, 'entrar'])->middleware('throttle:10,1');

Route::get('/produtos', [ProdutoController::class, 'listar']);
Route::get('/produtos/{produto}', [ProdutoController::class, 'mostrar'])->whereNumber('produto');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/sair', [AutenticacaoController::class, 'sair']);

    Route::get('/pagamentos', [PagamentoController::class, 'listar']);
    Route::post('/pagamentos', [PagamentoController::class, 'criar']);
    Route::get('/pagamentos/{pagamento}', [PagamentoController::class, 'mostrar'])->whereNumber('pagamento');
    Route::post('/pagamentos/{pagamento}/confirmar', [PagamentoController::class, 'confirmar'])->whereNumber('pagamento');
    Route::post('/pagamentos/{pagamento}/cancelar', [PagamentoController::class, 'cancelar'])->whereNumber('pagamento');
    Route::post('/pagamentos/{pagamento}/estornar', [PagamentoController::class, 'estornar'])->whereNumber('pagamento');
});
