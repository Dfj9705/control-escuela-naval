<?php

use App\Http\Controllers\Disciplina\BoletaDemeritosController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Disciplina\BoletaArrestoController;
use App\Http\Controllers\Disciplina\BoletaFirmadaController;
use App\Http\Controllers\Pafe\BoletaPafeController;

Route::get('/', function () {
    return view('welcome');
});


Route::middleware(['auth'])
    ->prefix('disciplina')
    ->name('disciplina.')
    ->group(function () {
        Route::get(
            '/sanciones/{sancion}/boleta-arresto',
            BoletaArrestoController::class
        )->name('boleta-arresto');
    });

Route::get(
    '/sanciones/{sancion}/boleta-firmada',
    BoletaFirmadaController::class
)->name('disciplina.boleta-firmada');


Route::get(
    '/sanciones/{sancion}/boleta-demeritos',
    BoletaDemeritosController::class
)->name('disciplina.boleta-demeritos');


Route::get('/pafe/intentos/{intento}/boleta', BoletaPafeController::class)
    ->middleware('auth')
    ->name('pafe.boleta');
