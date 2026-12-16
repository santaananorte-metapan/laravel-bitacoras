<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiNotificacion;
use App\Http\Controllers\Api\AppTicketController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('prueba-noti',  [ApiNotificacion::class, 'enviarNotificacion']);
Route::get('lista/ticket-pendientes',  [ApiNotificacion::class, 'listaTicketPendientes']);


// ===================== APP MÓVIL DE TICKETS (header X-App-Key) =====================
Route::prefix('app')->middleware('clave.app')->group(function () {
    Route::post('login', [AppTicketController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AppTicketController::class, 'logout']);
        Route::get('tickets', [AppTicketController::class, 'tickets']);
        Route::post('tickets/{id}/guardar', [AppTicketController::class, 'guardar'])->whereNumber('id');
        Route::post('tickets/{id}/estado', [AppTicketController::class, 'estado'])->whereNumber('id');
    });
});
