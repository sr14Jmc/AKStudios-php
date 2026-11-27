<?php

/**
 * Rutas de la web pública y del panel (/panel). Las direcciones de la web
 * son las mismas de la versión React (y de la web actual), para no romper
 * enlaces ni buscadores.
 */

use App\Http\Controllers\Panel\AccountController;
use App\Http\Controllers\Panel\AuthController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\TeamController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\RequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/servicios', [PageController::class, 'inner'])->defaults('page', 'servicios')->name('services');
Route::get('/portafolio', [PageController::class, 'inner'])->defaults('page', 'portafolio')->name('portfolio');
Route::get('/nuestra-historia', [PageController::class, 'inner'])->defaults('page', 'historia')->name('story');
Route::get('/paquetes', [PageController::class, 'inner'])->defaults('page', 'paquetes')->name('packages');
Route::get('/contacto', [PageController::class, 'inner'])->defaults('page', 'contacto')->name('contact');

// Formularios: los envíos tienen límite de intentos por visitante (antispam).
Route::get('/cotizar', [RequestController::class, 'quote'])->name('quote');
Route::post('/cotizar', [RequestController::class, 'storeQuote'])->middleware('throttle:web-requests')->name('quote.store');
Route::get('/reservar-sesion', [RequestController::class, 'booking'])->name('booking');
Route::post('/reservar-sesion', [RequestController::class, 'storeReservation'])->middleware('throttle:web-requests')->name('booking.store');
Route::get('/reservar-sesion/disponibilidad', [RequestController::class, 'month'])->middleware('throttle:availability')->name('booking.month');
// Pocos intentos por minuto para que no se adivinen códigos.
Route::post('/reservar-sesion/consulta', [RequestController::class, 'lookup'])->middleware('throttle:booking-lookup')->name('booking.lookup');

/*
 * Panel del estudio (/panel). Ingreso y "Solicitar acceso" son públicos;
 * el resto exige una cuenta aprobada y activa, y una contraseña propia.
 */
Route::prefix('panel')->name('panel.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:panel-login')->name('login.attempt');
        Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
        Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:web-requests')->name('register.store');
    });

    Route::middleware(['panel', 'panel.password'])->group(function () {
        Route::post('/salir', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('home');
        Route::get('/cuenta', [AccountController::class, 'show'])->name('account');
        Route::put('/cuenta/contrasena', [AccountController::class, 'updatePassword'])->name('account.password');

        Route::middleware('panel.admin')->group(function () {
            Route::get('/equipo', [TeamController::class, 'index'])->name('team');
            Route::post('/equipo', [TeamController::class, 'store'])->name('team.store');
            Route::put('/equipo/{member}', [TeamController::class, 'update'])->name('team.update');
            Route::post('/equipo/{member}/contrasena', [TeamController::class, 'resetPassword'])->name('team.password');
            Route::delete('/equipo/{member}', [TeamController::class, 'destroy'])->name('team.destroy');
        });
    });
});
