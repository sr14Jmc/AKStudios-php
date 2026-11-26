<?php

/**
 * Rutas de la web pública. Las direcciones son las mismas de la versión
 * React (y de la web actual), para no romper enlaces ni buscadores.
 */

use App\Http\Controllers\Web\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/servicios', [PageController::class, 'inner'])->defaults('page', 'servicios')->name('services');
Route::get('/portafolio', [PageController::class, 'inner'])->defaults('page', 'portafolio')->name('portfolio');
Route::get('/nuestra-historia', [PageController::class, 'inner'])->defaults('page', 'historia')->name('story');
Route::get('/paquetes', [PageController::class, 'inner'])->defaults('page', 'paquetes')->name('packages');
Route::get('/contacto', [PageController::class, 'inner'])->defaults('page', 'contacto')->name('contact');
