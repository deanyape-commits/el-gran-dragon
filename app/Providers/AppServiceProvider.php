<?php

namespace App\Providers;

use App\Http\Controllers\HomeController;
use App\Models\Ajuste;
use App\Models\Reclamo;
use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        Paginator::defaultView('partials.paginacion');

        if ($proxies = config('app.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }

        // La portada se guarda en caché: se renueva en cuanto cambia cualquier contenido que muestra
        // (se escucha el evento global para no adelantar el arranque de los modelos ni pisar sus propios eventos)
        $modelosPortada = [Ajuste::class, \App\Models\Categoria::class, \App\Models\Destacado::class, \App\Models\Local::class,
            \App\Models\Plato::class, \App\Models\Red::class, Reserva::class, \App\Models\Reto::class, \App\Models\Video::class];
        Event::listen(['eloquent.saved: *', 'eloquent.deleted: *'], function (string $evento) use ($modelosPortada) {
            if (in_array(substr($evento, strpos($evento, ':') + 2), $modelosPortada, true)) {
                Cache::forget(HomeController::CACHE);
            }
        });

        // Configuración del negocio disponible en todas las vistas como $ajustes
        View::composer(['layouts.*', 'home', 'reservas.*', 'legal.*', 'admin.*', 'emails.*'], function ($view) {
            $view->with('ajustes', Ajuste::todos());
        });

        // Redes sociales para la franja superior y el pie de página
        View::composer('layouts.publico', function ($view) {
            $view->with('redesSociales', \Illuminate\Support\Facades\Schema::hasTable('redes')
                ? \App\Models\Red::orderBy('orden')->orderBy('id')->get()
                : collect());
        });

        // Contadores del menú lateral del panel
        View::composer('layouts.admin', function ($view) {
            $view->with('menuContadores', [
                // Por validar: reservas nuevas + pagos del saldo enviados desde la web
                'reservas' => Reserva::where('estado', 'pendiente')->count()
                    + Reserva::where('estado', 'confirmada')->whereNotNull('saldo_reportado_at')->whereNull('saldo_pagado_at')->count(),
                'reclamos' => Reclamo::whereNull('respondido_at')->count(),
            ]);
        });
    }
}
