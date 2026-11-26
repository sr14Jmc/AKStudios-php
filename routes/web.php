<?php

/**
 * Rutas de la web pública. Las direcciones son las mismas de la versión
 * React (y de la web actual), para no romper enlaces ni buscadores.
 */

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
