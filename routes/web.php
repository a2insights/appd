<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('associados/carteirinhas/validacao/{uuid}', [App\Http\Controllers\CarteirinhaController::class, 'validacao'])
    ->name('associados.carteirinhas.validacao');

Route::get('associados/carteirinhas/previa/{uuid?}', [App\Http\Controllers\CarteirinhaController::class, 'previa'])
    ->middleware('auth')
    ->name('associados.carteirinhas.previa');

Route::get('associados/carteirinhas/{carteirinha}/pdf', [App\Http\Controllers\CarteirinhaController::class, 'pdf'])
    ->middleware('auth')
    ->name('associados.carteirinhas.pdf');

Route::get('atendimentos/{atendimento}/declaracao/pdf', [App\Http\Controllers\AtendimentoController::class, 'declaracaoPdf'])
    ->middleware('auth')
    ->name('atendimentos.declaracao.pdf');

Route::get('encaminhamentos/{encaminhamento}/pdf', [App\Http\Controllers\EncaminhamentoController::class, 'pdf'])
    ->middleware('auth')
    ->name('encaminhamentos.pdf');

Route::get('/', function () {
    return redirect('/admin');
});
