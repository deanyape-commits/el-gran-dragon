<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use App\Mail\ReservaNueva;
use App\Models\Ajuste;
use App\Models\Reto;
use App\Models\User;
use App\Support\Respaldo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Rendimiento, seguridad, SEO, respaldos y avisos. */
class OptimizacionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_portada_usa_cache_y_se_renueva_al_editar(): void
    {
        $this->get('/')->assertOk()->assertSee('Hamburguesa Extrema');
        $this->assertTrue(Cache::has(HomeController::CACHE));

        // Al editar un reto desde el panel la portada muestra el cambio de inmediato
        Reto::where('nombre', 'Hamburguesa Extrema')->first()->update(['nombre' => 'Hamburguesa Titánica']);
        $this->assertFalse(Cache::has(HomeController::CACHE));
        $this->get('/')->assertSee('Hamburguesa Titánica');

        // Lo mismo al cambiar la configuración
        $this->get('/');
        Ajuste::guardar(['whatsapp' => '911222333']);
        $this->assertFalse(Cache::has(HomeController::CACHE));
    }

    public function test_recursos_propios_sin_servidores_externos(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $html);
        $this->assertStringContainsString('fonts/fonts.css', $html);
        $this->assertStringContainsString('img/logo-nav.webp', $html);
        $this->assertStringNotContainsString('src="'.asset('img/logo.png'), $html);

        foreach (['fonts/fonts.css', 'vendor/tabler/tabler-icons.min.css', 'img/logo.webp', 'img/logo-nav.webp', 'img/favicon-48.png', 'img/apple-touch-icon.png', 'img/og-portada.jpg'] as $archivo) {
            $this->assertFileExists(public_path($archivo));
        }
        // Todas las fuentes que piden los CSS existen
        foreach (['fonts/fonts.css' => 'fonts', 'vendor/tabler/tabler-icons.min.css' => 'vendor/tabler'] as $css => $carpeta) {
            preg_match_all('#url\(["\']?([^)"\'?]+)#', File::get(public_path($css)), $m);
            foreach ($m[1] as $fuente) {
                $this->assertFileExists(public_path($carpeta.'/'.$fuente));
            }
        }
    }

    public function test_cabeceras_de_seguridad(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->actingAs(User::first());
        $this->assertStringContainsString('no-store', $this->get('/admin')->headers->get('Cache-Control'));
    }

    public function test_seo_sitemap_robots_e_imagen_para_compartir(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('home'), false)->assertSee(route('reservas.create'), false)->assertDontSee('/admin', false);

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: '.route('sitemap'));

        $this->get('/')->assertSee('img/og-portada.jpg', false)->assertSee('og:image:width', false)->assertSee('"@type":"Restaurant"', false);
    }

    public function test_paginas_de_error_propias(): void
    {
        foreach ([403, 419, 429, 500, 503] as $codigo) {
            $html = view("errors.{$codigo}", ['exception' => new \Exception])->render();
            $this->assertStringContainsString((string) $codigo, $html);
            $this->assertStringContainsString('El Gran Dragón', $html);
        }
    }

    public function test_videos_subidos_se_cargan_al_verse(): void
    {
        Storage::fake('public');
        \App\Models\Video::create(['titulo' => 'Récord', 'tipo' => 'archivo', 'archivo' => 'videos/a.mp4', 'formato' => 'horizontal']);

        $this->get('/')->assertSee('data-src=', false)->assertSee('preload="none"', false);
    }

    public function test_aviso_por_correo_de_reserva_nueva(): void
    {
        Mail::fake();
        Storage::fake('local');

        // Sin correo del negocio configurado no se envía nada
        $this->post('/reservas', $this->datosReserva())->assertRedirect();
        Mail::assertNothingSent();

        Ajuste::guardar(['email' => 'reservas@elgrandragon.pe']);
        $this->post('/reservas', $this->datosReserva(['hora' => '17:00']))->assertRedirect();
        Mail::assertSent(ReservaNueva::class, fn ($m) => $m->hasTo('reservas@elgrandragon.pe') && $m->reserva->nombres === 'Luis');

        $html = (new ReservaNueva(\App\Models\Reserva::latest('id')->first()))->render();
        $this->assertStringContainsString('Revisar en el panel', $html);
    }

    public function test_copias_de_seguridad(): void
    {
        $antes = File::glob(Respaldo::carpeta().'/respaldo-*.zip');

        try {
            $this->actingAs(User::first());
            $this->get('/admin/configuracion')->assertOk()->assertSee('Copias de seguridad');
            $this->post('/admin/respaldos')->assertSessionHas('ok');

            $nuevo = collect(File::glob(Respaldo::carpeta().'/respaldo-*.zip'))->diff($antes)->first();
            $this->assertNotNull($nuevo);

            $zip = new \ZipArchive;
            $zip->open($nuevo);
            $this->assertGreaterThan(0, count(array_filter(range(0, $zip->numFiles - 1), fn ($i) => str_starts_with($zip->getNameIndex($i), 'base-de-datos/'))));
            $this->assertNotFalse($zip->locateName('LEEME.txt'));
            $zip->close();

            $this->get('/admin/respaldos/'.basename($nuevo))->assertOk()->assertDownload(basename($nuevo));
            // No se puede descargar otro archivo del servidor cambiando el nombre
            $this->get('/admin/respaldos/..%2F..%2F.env')->assertNotFound();

            auth()->logout();
            $this->get('/admin/respaldos/'.basename($nuevo))->assertRedirect(route('admin.login'));
        } finally {
            foreach (collect(File::glob(Respaldo::carpeta().'/respaldo-*.zip'))->diff($antes) as $f) {
                File::delete($f);
            }
        }
    }

    private function datosReserva(array $cambios = []): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cmp').'.jpg';
        copy(public_path('img/logo.jpg'), $tmp);

        $fecha = now()->addDay()->startOfDay();
        while (! in_array($fecha->dayOfWeek, [4, 5, 6, 0], true)) {
            $fecha->addDay();
        }

        return array_merge([
            'reto_id' => Reto::first()->id,
            'nombres' => 'Luis',
            'apellidos' => 'Ramírez Soto',
            'celular' => '987654321',
            'dni' => '45678912',
            'fecha' => $fecha->toDateString(),
            'hora' => '16:00',
            'adelanto_metodo' => 'yape',
            'comprobante' => new UploadedFile($tmp, 'yape.jpg', 'image/jpeg', null, true),
            'acepta_bases' => '1',
            'acepta_privacidad' => '1',
        ], $cambios);
    }
}
