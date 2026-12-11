<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReclamoController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sitio público
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/reservar', [ReservaController::class, 'create'])->name('reservas.create');
Route::post('/reservas', [ReservaController::class, 'store'])->name('reservas.store')->middleware('throttle:10,1');
Route::get('/reservas/disponibilidad', [ReservaController::class, 'disponibilidad'])->name('reservas.disponibilidad')->middleware('throttle:60,1');
Route::get('/reservas/{token}', [ReservaController::class, 'confirmacion'])->name('reservas.confirmacion');
Route::post('/reservas/{token}/saldo', [ReservaController::class, 'pagarSaldo'])->name('reservas.saldo')->middleware('throttle:10,1');
Route::get('/reservas/{token}/estado', [ReservaController::class, 'estado'])->name('reservas.estado')->middleware('throttle:180,1'); // varios clientes pueden compartir el WiFi del local

Route::view('/bases-de-los-retos', 'legal.bases')->name('bases');
Route::view('/politica-de-privacidad', 'legal.privacidad')->name('privacidad');

Route::get('/libro-de-reclamaciones', [ReclamoController::class, 'create'])->name('reclamos.create');
Route::post('/libro-de-reclamaciones', [ReclamoController::class, 'store'])->name('reclamos.store')->middleware('throttle:5,1');
Route::get('/libro-de-reclamaciones/enviado', [ReclamoController::class, 'enviado'])->name('reclamos.enviado');

/*
|--------------------------------------------------------------------------
| Panel de administración
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'create'])->name('login');
        Route::post('/login', [Admin\AuthController::class, 'store'])->name('login.store')->middleware('throttle:5,1');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'destroy'])->name('logout');

        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // Reservas
        Route::get('/reservas', [Admin\ReservaController::class, 'index'])->name('reservas.index');
        Route::get('/reservas/exportar', [Admin\ReservaController::class, 'exportar'])->name('reservas.exportar');
        Route::get('/novedades', [Admin\ReservaController::class, 'novedades'])->name('novedades');
        Route::get('/reservas/{reserva}', [Admin\ReservaController::class, 'show'])->name('reservas.show');
        Route::get('/reservas/{reserva}/comprobante', [Admin\ReservaController::class, 'comprobante'])->name('reservas.comprobante');
        Route::patch('/reservas/{reserva}/confirmar', [Admin\ReservaController::class, 'confirmar'])->name('reservas.confirmar');
        Route::patch('/reservas/{reserva}/rechazar', [Admin\ReservaController::class, 'rechazar'])->name('reservas.rechazar');
        Route::patch('/reservas/{reserva}/saldo', [Admin\ReservaController::class, 'cobrarSaldo'])->name('reservas.saldo');
        Route::get('/reservas/{reserva}/comprobante-saldo', [Admin\ReservaController::class, 'comprobanteSaldo'])->name('reservas.comprobante-saldo');
        Route::patch('/reservas/{reserva}/saldo/verificar', [Admin\ReservaController::class, 'verificarSaldo'])->name('reservas.saldo.verificar');
        Route::patch('/reservas/{reserva}/saldo/rechazar', [Admin\ReservaController::class, 'rechazarSaldo'])->name('reservas.saldo.rechazar');
        Route::patch('/reservas/{reserva}/no-asistio', [Admin\ReservaController::class, 'noAsistio'])->name('reservas.no-asistio');
        Route::patch('/reservas/{reserva}/resultado', [Admin\ReservaController::class, 'resultado'])->name('reservas.resultado');

        // Retos
        Route::resource('retos', Admin\RetoController::class)->except('show');
        Route::patch('/retos/{reto}/activo', [Admin\RetoController::class, 'toggle'])->name('retos.toggle');

        // Portada (platos estrella)
        Route::get('/portada', [Admin\DestacadoController::class, 'index'])->name('destacados.index');
        Route::post('/portada', [Admin\DestacadoController::class, 'store'])->name('destacados.store');
        Route::put('/portada/{destacado}', [Admin\DestacadoController::class, 'update'])->name('destacados.update');
        Route::patch('/portada/{destacado}/{direccion}', [Admin\DestacadoController::class, 'mover'])->whereIn('direccion', ['arriba', 'abajo'])->name('destacados.mover');
        Route::delete('/portada/{destacado}', [Admin\DestacadoController::class, 'destroy'])->name('destacados.destroy');

        // Carta
        Route::resource('platos', Admin\PlatoController::class)->except('show');
        Route::patch('/platos/{plato}/visible', [Admin\PlatoController::class, 'toggle'])->name('platos.toggle');
        Route::post('/categorias', [Admin\CategoriaController::class, 'store'])->name('categorias.store');
        Route::put('/categorias/{categoria}', [Admin\CategoriaController::class, 'update'])->name('categorias.update');
        Route::delete('/categorias/{categoria}',[Admin\CategoriaController::class, 'destroy'])->name('categorias.destroy');

        // Libro de Reclamaciones
        Route::get('/reclamos', [Admin\ReclamoController::class, 'index'])->name('reclamos.index');
        Route::get('/reclamos/{reclamo}', [Admin\ReclamoController::class, 'show'])->name('reclamos.show');
        Route::patch('/reclamos/{reclamo}/responder', [Admin\ReclamoController::class, 'responder'])->name('reclamos.responder');

        // Salón de la Fama con nombres (solo admin; la web pública no muestra nombres)
        Route::get('/salon-de-la-fama', [Admin\SalonController::class, 'index'])->name('salon.index');

        // Videos del Salón de la Fama
        Route::get('/videos', [Admin\VideoController::class, 'index'])->name('videos.index');
        Route::post('/videos', [Admin\VideoController::class, 'store'])->name('videos.store');
        Route::get('/videos/{video}/editar', [Admin\VideoController::class, 'edit'])->name('videos.edit');
        Route::put('/videos/{video}', [Admin\VideoController::class, 'update'])->name('videos.update');
        Route::delete('/videos/{video}',[Admin\VideoController::class, 'destroy'])->name('videos.destroy');

        // Locales
        Route::get('/locales', [Admin\LocalController::class, 'index'])->name('locales.index');
        Route::post('/locales', [Admin\LocalController::class, 'store'])->name('locales.store');
        Route::put('/locales/{local}', [Admin\LocalController::class, 'update'])->name('locales.update');
        Route::patch('/locales/{local}/retos', [Admin\LocalController::class, 'retos'])->name('locales.retos');
        Route::delete('/locales/{local}', [Admin\LocalController::class, 'destroy'])->name('locales.destroy');

        // Redes sociales
        Route::get('/redes', [Admin\RedController::class, 'index'])->name('redes.index');
        Route::post('/redes', [Admin\RedController::class, 'store'])->name('redes.store');
        Route::put('/redes/{red}', [Admin\RedController::class, 'update'])->name('redes.update');
        Route::delete('/redes/{red}', [Admin\RedController::class, 'destroy'])->name('redes.destroy');

        // Configuración
        Route::get('/configuracion', [Admin\ConfiguracionController::class, 'edit'])->name('configuracion');
        Route::put('/configuracion', [Admin\ConfiguracionController::class, 'update'])->name('configuracion.update');
        Route::put('/configuracion/password', [Admin\ConfiguracionController::class, 'password'])->name('configuracion.password');
        Route::post('/respaldos', [Admin\ConfiguracionController::class, 'crearRespaldo'])->name('respaldos.crear')->middleware('throttle:5,1');
        Route::get('/respaldos/{nombre}', [Admin\ConfiguracionController::class, 'descargarRespaldo'])->name('respaldos.descargar');
    });
});
