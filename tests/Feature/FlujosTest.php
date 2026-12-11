<?php

namespace Tests\Feature;

use App\Mail\ReclamoRegistrado;
use App\Mail\ReclamoRespondido;
use App\Models\Reclamo;
use App\Models\Reserva;
use App\Models\Reto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlujosTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function comprobante(): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cmp').'.jpg';
        copy(public_path('img/logo.jpg'), $tmp);

        return new UploadedFile($tmp, 'yape.jpg', 'image/jpeg', null, true);
    }

    /** Próxima fecha válida (jueves a domingo) con al menos 1 día de anticipación. */
    private function fechaValida(): Carbon
    {
        $f = now()->addDay()->startOfDay();
        while (! in_array($f->dayOfWeek, [4, 5, 6, 0], true)) {
            $f->addDay();
        }

        return $f;
    }

    private function datosReserva(array $cambios = []): array
    {
        return array_merge([
            'reto_id' => Reto::first()->id,
            'nombres' => 'Luis',
            'apellidos' => 'Ramírez Soto',
            'celular' => '987654321',
            'dni' => '45678912',
            'fecha' => $this->fechaValida()->toDateString(),
            'hora' => '16:00',
            'adelanto_metodo' => 'yape',
            'comprobante' => $this->comprobante(),
            'acepta_bases' => '1',
            'acepta_privacidad' => '1',
        ], $cambios);
    }

    public function test_paginas_publicas_cargan(): void
    {
        $this->get('/')->assertOk()->assertSee('Hamburguesa Extrema')->assertSee('Salchipapa El Gran Dragón')->assertSee('Con chaufa')->assertSee('Caldo de gallina')->assertSee('12<sup>.50</sup>', false)->assertSee('cp-cajas', false)->assertSee('cp-ancho', false)->assertSee('cp-cols-head', false)->assertSee('S/ 2,000');
        $this->get('/bases-de-los-retos')->assertOk()->assertSee('Alitas Picantes Extremo');
        $this->get('/politica-de-privacidad')->assertOk()->assertSee('ARCO');
        $this->get('/libro-de-reclamaciones')->assertOk()->assertSee(now()->year.'-000001');
    }

    public function test_reservar_es_una_pagina_separada(): void
    {
        $alitas = Reto::where('nombre', 'Alitas Picantes Extremo')->first();

        // La portada ya no tiene el formulario, solo enlaces a /reservar
        $this->get('/')->assertOk()
            ->assertDontSee('id="form-reserva"', false)
            ->assertSee(route('reservas.create', ['reto' => $alitas->id]), false);

        // La página de reserva abre con el reto elegido y su resumen
        $this->get(route('reservas.create', ['reto' => $alitas->id]))->assertOk()
            ->assertSee('id="form-reserva"', false)
            ->assertSee('Reserva tu reto')
            ->assertSee('<option value="'.$alitas->id.'"', false)
            ->assertSee('S/ 35'); // adelanto de las alitas

        // Un reto inexistente no rompe la página
        $this->get('/reservar?reto=999')->assertOk();
    }

    public function test_cliente_reserva_un_reto(): void
    {
        Storage::fake('local');

        $resp = $this->post('/reservas', $this->datosReserva());

        $reserva = Reserva::first();
        $this->assertNotNull($reserva);
        $resp->assertRedirect(route('reservas.confirmacion', $reserva->token));
        $this->assertSame('EGD-0001', $reserva->codigo);
        $this->assertSame('pendiente', $reserva->estado);
        $this->assertEquals(40, (float) $reserva->adelanto);
        Storage::disk('local')->assertExists($reserva->comprobante);

        $this->get(route('reservas.confirmacion', $reserva->token))->assertOk()->assertSee('EGD-0001')->assertSee('¡Reserva recibida!');
    }

    public function test_reserva_rechaza_dia_no_disponible_y_fecha_pasada(): void
    {
        Storage::fake('local');
        $lunes = now()->addDay()->next(Carbon::MONDAY);

        $this->post('/reservas', $this->datosReserva(['fecha' => $lunes->toDateString()]))->assertSessionHasErrors('fecha');
        $this->post('/reservas', $this->datosReserva(['fecha' => now()->toDateString()]))->assertSessionHasErrors('fecha');
        $this->post('/reservas', $this->datosReserva(['acepta_bases' => null]))->assertSessionHasErrors('acepta_bases');
        $this->post('/reservas', $this->datosReserva(['celular' => '12345']))->assertSessionHasErrors('celular');
        $this->assertSame(0, Reserva::count());
    }

    public function test_reserva_respeta_cupos_por_hora(): void
    {
        Storage::fake('local');
        $this->post('/reservas', $this->datosReserva());
        $this->post('/reservas', $this->datosReserva());
        $this->post('/reservas', $this->datosReserva())->assertSessionHasErrors('hora');
        $this->assertSame(2, Reserva::count());
    }

    public function test_admin_requiere_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->post('/admin/login', ['email' => 'admin@elgrandragon.pe', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['email' => 'admin@elgrandragon.pe', 'password' => 'clave-de-prueba'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_admin_gestiona_reserva_completa(): void
    {
        Storage::fake('local');
        $this->post('/reservas', $this->datosReserva());
        $reserva = Reserva::first();
        $admin = User::first();

        $this->actingAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Luis Ramírez Soto');
        $this->get('/admin/reservas')->assertOk()->assertSee('EGD-0001');
        $this->get(route('admin.reservas.show', $reserva))->assertOk()->assertSee('Confirmar y enviar por WhatsApp');
        $this->get(route('admin.reservas.comprobante', $reserva))->assertOk();

        $this->patch(route('admin.reservas.confirmar', $reserva))
            ->assertRedirect(route('admin.reservas.show', $reserva))
            ->assertSessionHas('whatsapp', fn ($url) => str_starts_with($url, 'https://wa.me/51987654321'));
        $this->assertSame('confirmada', $reserva->fresh()->estado);

        // Sin pagar el saldo no se puede registrar el resultado
        $this->patch(route('admin.reservas.resultado', $reserva), ['resultado' => 'gano'])->assertStatus(422);

        // Llega y paga el 50% restante → listo para el reto
        $this->patch(route('admin.reservas.saldo', $reserva), ['saldo_metodo' => 'efectivo'])->assertSessionHasNoErrors();
        $reserva->refresh();
        $this->assertSame('lista', $reserva->estado);
        $this->assertTrue($reserva->pagado_completo);
        $this->assertEquals(80, $reserva->total_pagado);
        $this->get(route('admin.reservas.show', $reserva))->assertOk()->assertSee('Listo para el reto');
        $this->get('/admin')->assertOk()->assertSee('S/ 80'); // cobrado en el mes = 40 + 40

        $this->patch(route('admin.reservas.resultado', $reserva), ['resultado' => 'gano', 'tiempo_logrado' => '9:41']);
        $this->assertSame('completada', $reserva->fresh()->estado);
        $this->assertSame('gano', $reserva->fresh()->resultado);

        $this->get(route('admin.reservas.exportar'))->assertOk();
    }

    public function test_reserva_con_transferencia_bancaria_y_voucher_pdf(): void
    {
        Storage::fake('local');

        // Sin datos bancarios configurados no se ofrece la transferencia
        $this->get('/reservar')->assertDontSee('Transferencia bancaria');
        $this->post('/reservas', $this->datosReserva(['adelanto_metodo' => 'transferencia']))->assertSessionHasErrors('adelanto_metodo');

        // El administrador configura su cuenta
        $this->actingAs(User::first())->put('/admin/configuracion', [
            'whatsapp' => '969866679', 'hora_inicio_retos' => 14, 'hora_fin_retos' => 20,
            'anticipacion_dias' => 1, 'cupos_por_hora' => 2,
            'banco_nombre' => 'BCP', 'banco_titular' => 'Mercedes Jany Tingo',
            'banco_cuenta' => '191-12345678-0-12', 'banco_cci' => '00219100123456780123',
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->get('/')->assertSee('00219100123456780123');
        $this->get('/reservar')->assertSee('Transferencia bancaria')->assertSee('00219100123456780123');

        $pdf = tempnam(sys_get_temp_dir(), 'vch').'.pdf';
        file_put_contents($pdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->post('/reservas', $this->datosReserva([
            'adelanto_metodo' => 'transferencia',
            'comprobante' => new UploadedFile($pdf, 'voucher.pdf', 'application/pdf', null, true),
        ]))->assertSessionHasNoErrors();

        $reserva = Reserva::first();
        $this->assertSame('transferencia', $reserva->adelanto_metodo);
        $this->assertTrue($reserva->comprobante_es_pdf);

        $this->actingAs(User::first());
        $this->get(route('admin.reservas.show', $reserva))->assertOk()->assertSee('Transferencia bancaria')->assertSee('Abrir PDF');
        $this->get(route('admin.reservas.comprobante', $reserva))->assertOk();

        // El saldo también se puede pagar por transferencia
        $this->patch(route('admin.reservas.confirmar', $reserva));
        $this->patch(route('admin.reservas.saldo', $reserva), ['saldo_metodo' => 'transferencia'])->assertSessionHasNoErrors();
        $this->assertSame('lista', $reserva->fresh()->estado);
    }

    public function test_disponibilidad_en_tiempo_real(): void
    {
        Storage::fake('local');
        $reto = Reto::first();
        $fecha = $this->fechaValida()->toDateString();
        $url = fn ($f) => route('reservas.disponibilidad', ['fecha' => $f, 'reto_id' => $reto->id]);

        $this->getJson($url($fecha))->assertOk()
            ->assertJsonPath('disponible', true)
            ->assertJsonPath('horas.2.hora', '16:00')
            ->assertJsonPath('horas.2.libres', 2);

        // Dos reservas llenan las 4 PM
        $this->post('/reservas', $this->datosReserva());
        $this->post('/reservas', $this->datosReserva());
        $this->getJson($url($fecha))->assertJsonPath('horas.2.libres', 0)->assertJsonPath('horas.3.libres', 2);

        // Un lunes no está disponible para este reto
        $lunes = now()->addDay()->next(Carbon::MONDAY)->toDateString();
        $this->getJson($url($lunes))->assertJsonPath('disponible', false);
        // Hoy tampoco (anticipación)
        $this->getJson($url(now()->toDateString()))->assertJsonPath('disponible', false);
    }

    public function test_salon_de_la_fama_sin_nombres_en_la_web(): void
    {
        Storage::fake('local');
        $this->get('/')->assertSee('Este lugar está esperando a su primer campeón');

        $this->post('/reservas', $this->datosReserva(['nombres' => 'Miguel Ángel', 'apellidos' => 'Paz Rojas', 'acepta_publicar' => '1']));
        $this->post('/reservas', $this->datosReserva(['nombres' => 'Rosa', 'apellidos' => 'Quispe', 'hora' => '17:00']));
        $this->actingAs(User::first());
        foreach (Reserva::all() as $r) {
            $this->patch(route('admin.reservas.confirmar', $r));
            $this->patch(route('admin.reservas.saldo', $r), ['saldo_metodo' => 'efectivo']);
            $this->patch(route('admin.reservas.resultado', $r), ['resultado' => 'gano', 'tiempo_logrado' => '9:10']);
        }
        auth()->logout();

        // Web pública: sin tarjetas de campeones ni nombres (ni en el HTML)
        $this->get('/')->assertDontSee('Campeón #')->assertDontSee('Este lugar está esperando a su primer campeón')
            ->assertDontSee('Miguel')->assertDontSee('Paz Rojas')->assertDontSee('Rosa')->assertDontSee('Quispe');
        $this->get('/reservar')->assertDontSee('acepta_publicar', false);

        // Panel: solo el administrador ve los nombres completos
        $this->get(route('admin.salon.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::first());
        $this->get(route('admin.salon.index'))->assertOk()->assertSee('Miguel Ángel Paz Rojas')->assertSee('Rosa Quispe')->assertSee('Solo visible para el administrador');
    }

    public function test_portada_inicial_muestra_los_retos_flotando(): void
    {
        $hamburguesa = Reto::where('nombre', 'Hamburguesa Extrema')->first();

        $this->get('/')->assertOk()
            ->assertSee('hero-visual carrusel', false)->assertSee('carrusel-puntos', false)
            ->assertSee('img/portada/reto-hamburguesa.png', false)
            ->assertSee('img/portada/reto-alitas.png', false)
            ->assertSee('img/portada/reto-salchipapa.png', false);

        // Si el reto se oculta, su foto sale de la portada
        $hamburguesa->update(['activo' => false]);
        $this->get('/')->assertDontSee('img/portada/reto-hamburguesa.png', false)->assertSee('img/portada/reto-alitas.png', false);
    }

    public function test_portada_con_platos_estrella(): void
    {
        Storage::fake('public');
        \App\Models\Destacado::query()->delete();
        // Sin fotos se ve el logo
        $this->get('/')->assertSee('logo-big', false)->assertDontSee('data-vitrina', false);

        $this->actingAs(User::first());
        $this->get('/admin/portada')->assertOk()->assertSee('Añadir plato');

        $pollo = \App\Models\Plato::where('nombre', '1/4 Pollo a la brasa')->whereNull('grupo')->first();
        $this->post('/admin/portada', [
            'imagen' => $this->comprobante(), 'titulo' => 'Pollo a la brasa', 'etiqueta' => 'Plato estrella',
            'plato_id' => $pollo->id, 'imagen_posicion' => '50% 50%', 'activo' => '1',
        ])->assertSessionHasNoErrors();
        $this->post('/admin/portada', ['imagen' => $this->comprobante(), 'titulo' => 'Lomo saltado', 'activo' => '1']);
        $this->post('/admin/portada', ['imagen' => $this->comprobante(), 'titulo' => 'Mostrito', 'activo' => '1']);
        // Se pueden añadir más platos (hasta el máximo)
        $this->post('/admin/portada', ['imagen' => $this->comprobante(), 'titulo' => 'Cuarto', 'activo' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(4, \App\Models\Destacado::count());
        \App\Models\Destacado::where('titulo', 'Cuarto')->delete();

        // Reordenar: Mostrito pasa antes que Lomo saltado
        $mostrito = \App\Models\Destacado::where('titulo', 'Mostrito')->first();
        $this->patch(route('admin.destacados.mover', [$mostrito, 'arriba']));
        $this->assertSame(['Pollo a la brasa', 'Mostrito', 'Lomo saltado'], \App\Models\Destacado::orderBy('orden')->pluck('titulo')->all());

        auth()->logout();
        $this->get('/')->assertSee('data-vitrina', false)
            ->assertSee('Pollo a la brasa')->assertSee('Plato estrella')->assertSee('Desde S/ 18')
            ->assertDontSee('logo-big', false);
    }

    public function test_locales_y_redes_ilimitados(): void
    {
        $this->actingAs(User::first());
        $this->get('/admin/locales')->assertOk()->assertSee('Añadir local');
        $this->get('/admin/redes')->assertOk()->assertSee('Añadir red social');

        // Sin locales: la web muestra "Próximamente"
        $this->get('/')->assertSee('Próximamente')->assertDontSee('locales-grid', false);

        // Primer local: queda automáticamente para los retos y como dirección principal
        $this->post('/admin/locales', ['nombre' => 'Local Centro', 'direccion' => 'Av. Principal 100'])->assertSessionHasNoErrors();
        $this->assertSame('Av. Principal 100', \App\Models\Ajuste::valor('direccion'));
        $this->get('/')->assertSee('Av. Principal 100')->assertDontSee('locales-grid', false);

        // Se añaden dos locales más (3 en total)
        $this->post('/admin/locales', ['nombre' => 'Local Norte', 'direccion' => 'Jr. Los Pinos 250', 'maps_url' => 'https://maps.app.goo.gl/norte'])->assertSessionHasNoErrors();
        $this->post('/admin/locales', ['nombre' => 'Local Sur', 'direccion' => 'Calle Sol 9', 'horario' => 'Viernes a domingo'])->assertSessionHasNoErrors();
        $this->assertSame(3, \App\Models\Local::count());
        $this->get('/')->assertSee('locales-grid', false)->assertSee('Local Norte')->assertSee('Calle Sol 9')
            ->assertSee('Retos:</b> solo en Local Centro', false);

        // Mover los retos al Local Norte
        $norte = \App\Models\Local::where('nombre', 'Local Norte')->first();
        $this->patch(route('admin.locales.retos', $norte));
        $this->assertSame(1, \App\Models\Local::where('retos', true)->count());
        $this->get('/')->assertSee('Retos:</b> solo en Local Norte', false);
        $this->get('/reservar')->assertSee('Dónde es el reto')->assertSee('Jr. Los Pinos 250');

        // Mensaje de WhatsApp con el lugar
        Storage::fake('local');
        auth()->logout();
        $this->post('/reservas', $this->datosReserva());
        $reserva = Reserva::first();
        $this->get(route('reservas.confirmacion', $reserva->token))->assertSee('Lugar del reto')->assertSee('Jr. Los Pinos 250');
        $this->assertStringContainsString('Lugar: Local Norte — Jr. Los Pinos 250', $reserva->load('reto')->mensajeConfirmacion());

        // Si se elimina el local de los retos, pasan al primero de la lista
        $this->actingAs(User::first());
        $this->delete(route('admin.locales.destroy', $norte));
        $this->assertSame('Local Centro', \App\Models\Ajuste::localRetos()['nombre']);

        // Mapa insertado inválido
        $this->post('/admin/locales', ['nombre' => 'X', 'direccion' => 'Y', 'maps_embed' => 'https://otro-sitio.com/mapa'])->assertSessionHasErrors('maps_embed');

        // Redes sociales: se pueden añadir varias, incluso de tipos nuevos
        $this->post('/admin/redes', ['tipo' => 'facebook', 'url' => 'https://facebook.com/elgrandragon'])->assertSessionHasNoErrors();
        $this->post('/admin/redes', ['tipo' => 'youtube', 'url' => 'https://youtube.com/@elgrandragon'])->assertSessionHasNoErrors();
        $this->post('/admin/redes', ['tipo' => 'facebook', 'url' => 'https://facebook.com/elgrandragon-norte'])->assertSessionHasNoErrors();
        $this->post('/admin/redes', ['tipo' => 'facebook', 'url' => 'no-es-un-enlace'])->assertSessionHasErrors('url');
        $this->assertSame(3, \App\Models\Red::count());
        $this->get('/')->assertSee('https://youtube.com/@elgrandragon', false)->assertSee('ti-brand-youtube', false)
            ->assertSee('https://facebook.com/elgrandragon-norte', false);

        $yt = \App\Models\Red::where('tipo', 'youtube')->first();
        $this->put(route('admin.redes.update', $yt), ['tipo' => 'tiktok', 'url' => 'https://tiktok.com/@elgrandragon'])->assertSessionHasNoErrors();
        $this->delete(route('admin.redes.destroy', \App\Models\Red::where('url', 'https://facebook.com/elgrandragon-norte')->first()));
        $this->get('/')->assertSee('https://tiktok.com/@elgrandragon', false)->assertDontSee('elgrandragon-norte', false);
    }

    public function test_videos_del_salon_de_la_fama(): void
    {
        Storage::fake('public');
        $this->get('/')->assertDontSee('data-videos', false);

        $this->actingAs(User::first());
        $this->get('/admin/videos')->assertOk()->assertSee('Añadir video');

        // Enlace de YouTube (varios formatos)
        $reto = Reto::first();
        $this->post('/admin/videos', ['titulo' => 'Miguel P. vence la Hamburguesa', 'detalle' => 'Tiempo: 9:41', 'reto_id' => $reto->id, 'tipo' => 'youtube', 'formato' => 'horizontal', 'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ?si=abc'])->assertSessionHasNoErrors();
        $this->post('/admin/videos', ['titulo' => 'Short', 'tipo' => 'youtube', 'formato' => 'horizontal', 'youtube_url' => 'https://www.youtube.com/shorts/aBcDeFgHiJk'])->assertSessionHasNoErrors();
        $this->post('/admin/videos', ['titulo' => 'Malo', 'tipo' => 'youtube', 'formato' => 'horizontal', 'youtube_url' => 'https://vimeo.com/123'])->assertSessionHasErrors('youtube_url');
        $this->assertSame(['dQw4w9WgXcQ', 'aBcDeFgHiJk'], \App\Models\Video::orderBy('id')->pluck('youtube_id')->all());
        // Los Shorts se guardan como verticales aunque se elija horizontal
        $this->assertSame('vertical', \App\Models\Video::where('youtube_id', 'aBcDeFgHiJk')->value('formato'));

        // TikTok: siempre vertical; el enlace corto no se acepta
        $this->post('/admin/videos', ['titulo' => 'Reto en TikTok', 'tipo' => 'tiktok', 'formato' => 'horizontal', 'tiktok_url' => 'https://www.tiktok.com/@elgrandragon/video/7312345678901234567?lang=es'])->assertSessionHasNoErrors();
        $this->post('/admin/videos', ['titulo' => 'Corto', 'tipo' => 'tiktok', 'formato' => 'vertical', 'tiktok_url' => 'https://vm.tiktok.com/ZMabc123/'])->assertSessionHasErrors('tiktok_url');
        $tiktok = \App\Models\Video::where('tipo', 'tiktok')->first();
        $this->assertSame(['7312345678901234567', 'vertical'], [$tiktok->tiktok_id, $tiktok->formato]);

        // Subir un archivo MP4
        $mp4 = tempnam(sys_get_temp_dir(), 'vid').'.mp4';
        file_put_contents($mp4, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));
        $this->post('/admin/videos', ['titulo' => 'Rosa Q. en las alitas', 'tipo' => 'archivo', 'formato' => 'vertical', 'archivo' => new UploadedFile($mp4, 'reto.mp4', 'video/mp4', null, true)])->assertSessionHasNoErrors();
        $archivo = \App\Models\Video::where('tipo', 'archivo')->first();
        Storage::disk('public')->assertExists($archivo->archivo);

        // Sin archivo ni enlace
        $this->post('/admin/videos', ['titulo' => 'Vacío', 'tipo' => 'archivo', 'formato' => 'horizontal'])->assertSessionHasErrors('archivo');

        auth()->logout();
        $this->get('/')->assertSee('data-videos', false)->assertSee('Videos de los campeones')
            ->assertSee('Miguel P. vence la Hamburguesa')->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('<video', false)->assertSee('videos-paginador', false)
            ->assertSee('Shorts y TikTok')->assertSee('tiktok.com/player/v1/7312345678901234567', false)->assertSee('data-por-pagina="5,3,2"', false);

        // Eliminar borra también el archivo
        $this->actingAs(User::first())->delete(route('admin.videos.destroy', $archivo));
        Storage::disk('public')->assertMissing($archivo->archivo);
        $this->assertSame(3, \App\Models\Video::count());
    }

    public function test_editar_videos(): void
    {
        Storage::fake('public');
        $this->actingAs(User::first());
        $mp4 = function () {
            $ruta = tempnam(sys_get_temp_dir(), 'vid').'.mp4';
            file_put_contents($ruta, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));

            return new UploadedFile($ruta, 'reto.mp4', 'video/mp4', null, true);
        };

        $this->post('/admin/videos', ['titulo' => 'Original', 'tipo' => 'archivo', 'formato' => 'horizontal', 'archivo' => $mp4()]);
        $video = \App\Models\Video::first();
        $archivo1 = $video->archivo;

        $this->get('/admin/videos')->assertSee(route('admin.videos.edit', $video), false);
        $this->get(route('admin.videos.edit', $video))->assertOk()->assertSee('Editar video')->assertSee('Video actual');

        // Cambiar solo textos y formato: el archivo se conserva (no hace falta volver a subirlo)
        $reto = Reto::first();
        $this->put(route('admin.videos.update', $video), ['titulo' => 'Nuevo título', 'detalle' => '9:41', 'reto_id' => $reto->id, 'tipo' => 'archivo', 'formato' => 'vertical'])->assertSessionHasNoErrors();
        $video->refresh();
        $this->assertSame(['Nuevo título', '9:41', $reto->id, 'vertical', $archivo1], [$video->titulo, $video->detalle, $video->reto_id, $video->formato, $video->archivo]);
        Storage::disk('public')->assertExists($archivo1);

        // Reemplazar el archivo: el anterior se borra
        $this->put(route('admin.videos.update', $video), ['titulo' => 'Nuevo título', 'tipo' => 'archivo', 'formato' => 'horizontal', 'archivo' => $mp4()])->assertSessionHasNoErrors();
        $video->refresh();
        $this->assertNotSame($archivo1, $video->archivo);
        Storage::disk('public')->assertMissing($archivo1);
        Storage::disk('public')->assertExists($video->archivo);

        // Cambiar a TikTok: queda vertical y el archivo subido se borra
        $archivo2 = $video->archivo;
        $this->put(route('admin.videos.update', $video), ['titulo' => 'Ahora en TikTok', 'tipo' => 'tiktok', 'formato' => 'horizontal', 'tiktok_url' => 'https://www.tiktok.com/@dragon/video/7312345678901234567'])->assertSessionHasNoErrors();
        $video->refresh();
        $this->assertSame(['tiktok', 'vertical', null], [$video->tipo, $video->formato, $video->archivo]);
        Storage::disk('public')->assertMissing($archivo2);

        // El formulario de edición reconoce el enlace guardado y se puede volver a guardar sin cambios
        $this->get(route('admin.videos.edit', $video))->assertSee('tiktok.com/embed/v2/7312345678901234567', false);
        $this->put(route('admin.videos.update', $video), ['titulo' => 'Ahora en TikTok', 'tipo' => 'tiktok', 'formato' => 'vertical', 'tiktok_url' => 'https://www.tiktok.com/embed/v2/7312345678901234567'])->assertSessionHasNoErrors();

        // Pasar de TikTok a archivo exige subir un archivo
        $this->put(route('admin.videos.update', $video), ['titulo' => 'X', 'tipo' => 'archivo', 'formato' => 'horizontal'])->assertSessionHasErrors('archivo');
    }

    /** MP4 mínimo con la duración indicada; $moovAlFinal imita los videos grabados con celular. */
    private function mp4ConDuracion(int $segundos, bool $moovAlFinal = false, int $version = 0): UploadedFile
    {
        $mvhd = $version === 1
            ? chr(1)."\0\0\0".pack('J', 0).pack('J', 0).pack('N', 600).pack('J', $segundos * 600).str_repeat("\0", 80)
            : chr(0)."\0\0\0".pack('N', 0).pack('N', 0).pack('N', 1000).pack('N', $segundos * 1000).str_repeat("\0", 80);
        $mvhd = pack('N', 8 + strlen($mvhd)).'mvhd'.$mvhd;
        $moov = pack('N', 8 + strlen($mvhd)).'moov'.$mvhd;
        $ftyp = pack('N', 24).'ftyp'.'mp42'.pack('N', 0).'mp42isom';
        $mdat = pack('N', 8 + 2048).'mdat'.str_repeat("\x11", 2048);
        $ruta = tempnam(sys_get_temp_dir(), 'dur').'.mp4';
        file_put_contents($ruta, $moovAlFinal ? $ftyp.$mdat.$moov : $ftyp.$moov.$mdat);

        return new UploadedFile($ruta, 'reto.mp4', 'video/mp4', null, true);
    }

    public function test_videos_de_hasta_5_minutos(): void
    {
        // Lectura de la duración (encabezado al inicio, al final y versión 1)
        $this->assertEqualsWithDelta(120, \App\Models\Video::duracionMp4($this->mp4ConDuracion(120)->getRealPath()), 0.01);
        $this->assertEqualsWithDelta(299, \App\Models\Video::duracionMp4($this->mp4ConDuracion(299, true)->getRealPath()), 0.01);
        $this->assertEqualsWithDelta(301, \App\Models\Video::duracionMp4($this->mp4ConDuracion(301, true, 1)->getRealPath()), 0.01);
        $this->assertSame(500 * 1024, \App\Models\Video::MAX_KB);

        Storage::fake('public');
        $this->actingAs(User::first());
        $this->get('/admin/videos')->assertSee('hasta 5 minutos y 500 MB');

        // 4:59 se acepta
        $this->post('/admin/videos', ['titulo' => 'Corto', 'tipo' => 'archivo', 'formato' => 'horizontal', 'archivo' => $this->mp4ConDuracion(299, true)])->assertSessionHasNoErrors();
        // 6:40 se rechaza
        $this->post('/admin/videos', ['titulo' => 'Largo', 'tipo' => 'archivo', 'formato' => 'horizontal', 'archivo' => $this->mp4ConDuracion(400)])
            ->assertSessionHasErrors(['archivo' => 'El video dura 6:40. El máximo es 5 minutos: recórtalo o súbelo a YouTube.']);
        $this->assertSame(['Corto'], \App\Models\Video::pluck('titulo')->all());
    }

    public function test_reto_sin_dias_se_muestra_pero_no_se_reserva(): void
    {
        Storage::fake('public');
        $this->actingAs(User::first());
        // Se puede crear un reto sin días desde el panel
        $this->post('/admin/retos', [
            'nombre' => 'Panetón Extremo', 'modalidad' => 'individual', 'participantes' => '1', 'tiempo' => '4 min',
            'inscripcion' => 60, 'premio' => 500, 'activo' => '1', 'imagen' => $this->comprobante(),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.retos.index'));
        $paneton = Reto::where('nombre', 'Panetón Extremo')->first();
        $this->assertSame([], $paneton->dias);
        $this->assertEquals(30, (float) $paneton->adelanto);
        $this->get('/admin/retos')->assertSee('Sin días: no se puede reservar');
        auth()->logout();

        // En la web aparece como "Muy pronto" y sin días
        $this->get('/')->assertSee('Panetón Extremo')->assertSee('Días por confirmar')->assertSee('Muy pronto')
            ->assertDontSee(route('reservas.create', ['reto' => $paneton->id]), false);
        // No aparece en el formulario de reserva ni se puede reservar
        $this->get('/reservar')->assertDontSee('<option value="'.$paneton->id.'"', false);
        Storage::fake('local');
        $this->post('/reservas', $this->datosReserva(['reto_id' => $paneton->id]))->assertSessionHasErrors('reto_id');
        $this->getJson(route('reservas.disponibilidad', ['fecha' => $this->fechaValida()->toDateString(), 'reto_id' => $paneton->id]))
            ->assertJsonPath('disponible', false);

        // Al asignarle días desde el panel, ya se puede reservar
        $this->actingAs(User::first())->put(route('admin.retos.update', $paneton), [
            'nombre' => 'Panetón Extremo', 'modalidad' => 'individual', 'participantes' => '1', 'tiempo' => '4 min',
            'inscripcion' => 60, 'premio' => 500, 'activo' => '1', 'dias' => [5, 6, 0],
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/reservar')->assertSee('<option value="'.$paneton->id.'"', false);
    }

    public function test_reto_mas_nuevo_va_al_centro_del_carrusel(): void
    {
        $nuevo = Reto::create([
            'nombre' => 'Panetón Extremo', 'modalidad' => 'individual', 'participantes' => '1', 'tiempo' => '4 min',
            'inscripcion' => 60, 'premio' => 500, 'dias' => [], 'activo' => true, 'orden' => 99,
        ]);

        $html = $this->get('/')->assertOk()->assertSee('data-retos-carrusel', false)->getContent();
        preg_match('~<section id="retos".*?</section>~s', $html, $seccion);
        preg_match_all('~<h3>([^<]+)</h3>~', $seccion[0], $m);

        // 5 retos: el nuevo queda en la posición del medio (índice 2) y marcado como "es-nuevo"
        $this->assertCount(5, $m[1]);
        $this->assertSame('Panetón Extremo', $m[1][2]);
        $this->assertMatchesRegularExpression('~class="[^"]*es-nuevo[^"]*"[^>]*>\s*<div class="img">\s*<img[^>]+alt="Panetón Extremo"~', $seccion[0]);
    }

    public function test_imagen_por_categoria_de_la_carta(): void
    {
        Storage::fake('public');
        $brasa = \App\Models\Categoria::where('nombre', 'Pollo a la brasa')->first();
        $mostritos = \App\Models\Categoria::where('nombre', 'Mostritos')->first();
        $this->get('/')->assertDontSee('cp-foto', false);

        $this->actingAs(User::first());
        $this->get(route('admin.platos.index', ['categoria' => $brasa->id]))->assertOk()->assertSee('Encuadre de la foto');

        // Subir imagen a una categoría de lista y a una de cajas
        $datos = fn ($c) => ['nombre' => $c->nombre, 'estilo' => $c->estilo, 'orden' => $c->orden, 'imagen' => $this->comprobante(), 'imagen_posicion' => '50% 40%'];
        $this->put(route('admin.categorias.update', $brasa), $datos($brasa))->assertSessionHasNoErrors();
        $this->put(route('admin.categorias.update', $mostritos), $datos($mostritos))->assertSessionHasNoErrors();
        $brasa->refresh();
        Storage::disk('public')->assertExists($brasa->imagen);

        $this->get('/')->assertSee('class="cp-foto"', false)->assertSee('cp-foto cp-foto-cajas', false)->assertSee($brasa->imagen_url, false);

        // Guardar sin elegir otra imagen la conserva; "Quitar imagen" la borra
        $this->put(route('admin.categorias.update', $brasa), ['nombre' => 'Pollo a la brasa', 'estilo' => 'lista'])->assertSessionHasNoErrors();
        $this->assertNotNull($brasa->fresh()->imagen);
        $ruta = $brasa->fresh()->imagen;
        $this->put(route('admin.categorias.update', $brasa), ['nombre' => 'Pollo a la brasa', 'estilo' => 'lista', 'quitar_imagen' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($brasa->fresh()->imagen);
        Storage::disk('public')->assertMissing($ruta);
    }

    public function test_fotos_subidas_se_optimizan_a_webp(): void
    {
        if (! \App\Support\Imagenes::disponible()) {
            $this->markTestSkipped('GD no está disponible.');
        }
        Storage::fake('public');
        $this->actingAs(User::first());

        // Foto grande de celular (3000 x 2000) para una categoría de la carta
        $brasa = \App\Models\Categoria::where('nombre', 'Pollo a la brasa')->first();
        $foto = UploadedFile::fake()->image('pollo.jpg', 3000, 2000);
        $this->put(route('admin.categorias.update', $brasa), ['nombre' => $brasa->nombre, 'estilo' => 'lista', 'imagen' => $foto])->assertSessionHasNoErrors();

        $ruta = $brasa->fresh()->imagen;
        $this->assertStringEndsWith('.webp', $ruta);
        Storage::disk('public')->assertExists($ruta);
        [$ancho, $alto] = getimagesize(Storage::disk('public')->path($ruta));
        $this->assertSame([1200, 800], [$ancho, $alto]);
        // El original (.jpg) no queda guardado
        $this->assertCount(1, Storage::disk('public')->files('categorias'));

        // PNG con transparencia (recorte para la portada): sigue siendo transparente
        $png = tempnam(sys_get_temp_dir(), 'rec').'.png';
        $img = imagecreatetruecolor(400, 400);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagefilledellipse($img, 200, 200, 200, 200, imagecolorallocate($img, 230, 120, 20));
        imagepng($img, $png);
        imagedestroy($img);
        $this->post('/admin/portada', ['imagen' => new UploadedFile($png, 'plato.png', 'image/png', null, true), 'titulo' => 'Plato', 'recorte' => '1', 'activo' => '1'])->assertSessionHasNoErrors();
        // Un dibujo simple puede quedarse en PNG si el WebP pesaría más; en ambos casos se mantiene la transparencia
        $guardada = Storage::disk('public')->path(\App\Models\Destacado::latest('id')->first()->imagen);
        $lienzo = str_ends_with($guardada, '.webp') ? imagecreatefromwebp($guardada) : imagecreatefrompng($guardada);
        $this->assertSame(127, (imagecolorat($lienzo, 5, 5) >> 24) & 0x7F, 'La esquina debe seguir transparente');
    }

    public function test_pagina_404_tematica(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('¡El Dragón se comió esta página!');
    }

    public function test_cliente_no_asistio(): void
    {
        Storage::fake('local');
        $this->post('/reservas', $this->datosReserva());
        $reserva = Reserva::first();
        $this->actingAs(User::first());

        $this->patch(route('admin.reservas.confirmar', $reserva));
        $this->patch(route('admin.reservas.no-asistio', $reserva));
        $this->assertSame('no_asistio', $reserva->fresh()->estado);
        $this->assertFalse($reserva->fresh()->pagado_completo);
    }

    public function test_adelanto_siempre_es_50_por_ciento(): void
    {
        foreach (Reto::all() as $reto) {
            $this->assertEquals($reto->inscripcion / 2, (float) $reto->adelanto, $reto->nombre);
        }
    }

    public function test_admin_rechaza_reserva(): void
    {
        Storage::fake('local');
        $this->post('/reservas', $this->datosReserva());
        $reserva = Reserva::first();

        $this->actingAs(User::first())->patch(route('admin.reservas.rechazar', $reserva), ['nota_admin' => 'Monto incorrecto']);
        $this->assertSame('rechazada', $reserva->fresh()->estado);
    }

    public function test_libro_de_reclamaciones_y_respuesta(): void
    {
        Mail::fake();

        $this->post('/libro-de-reclamaciones', [
            'nombres' => 'Diego', 'apellidos' => 'Flores', 'tipo_documento' => 'DNI', 'numero_documento' => '47852369',
            'domicilio' => 'Av. Ejemplo 123', 'telefono' => '934567890', 'email' => 'diego@example.com',
            'bien_tipo' => 'servicio', 'monto_reclamado' => '80', 'bien_descripcion' => 'Reto hamburguesa',
            'tipo' => 'reclamo', 'detalle' => 'El cronómetro empezó antes.', 'pedido' => 'Repetir el reto.',
            'acepta_datos' => '1',
        ])->assertRedirect(route('reclamos.enviado'));

        $reclamo = Reclamo::first();
        $this->assertSame(now()->year.'-000001', $reclamo->numero);
        $this->assertSame(15, $reclamo->dias_habiles_restantes);
        Mail::assertSent(ReclamoRegistrado::class);

        $this->actingAs(User::first());
        $this->get('/admin/reclamos')->assertOk()->assertSee($reclamo->numero);
        $this->get(route('admin.reclamos.show', $reclamo))->assertOk();
        $this->patch(route('admin.reclamos.responder', $reclamo), ['respuesta' => 'Revisamos el video y le ofrecemos repetir el reto sin costo.']);
        $this->assertNotNull($reclamo->fresh()->respondido_at);
        Mail::assertSent(ReclamoRespondido::class);
    }

    public function test_reclamo_de_menor_exige_apoderado(): void
    {
        $this->post('/libro-de-reclamaciones', [
            'nombres' => 'Ana', 'apellidos' => 'Ríos', 'tipo_documento' => 'DNI', 'numero_documento' => '7777',
            'domicilio' => 'X', 'telefono' => '9', 'email' => 'ana@example.com', 'es_menor' => '1',
            'bien_tipo' => 'producto', 'bien_descripcion' => 'X', 'tipo' => 'queja', 'detalle' => 'X', 'pedido' => 'X',
            'acepta_datos' => '1',
        ])->assertSessionHasErrors(['apoderado_nombre', 'apoderado_documento']);
    }

    public function test_admin_paginas_de_contenido(): void
    {
        $this->actingAs(User::first());
        $reto = Reto::first();

        $this->get('/admin/retos')->assertOk();
        $this->get('/admin/retos/create')->assertOk();
        $this->get(route('admin.retos.edit', $reto))->assertOk();
        $this->put(route('admin.retos.update', $reto), [
            'nombre' => 'Hamburguesa Mega', 'modalidad' => 'individual', 'participantes' => '1', 'tiempo' => '12 min',
            'inscripcion' => 90, 'adelanto' => 10, 'premio' => 1500, 'dias' => [5, 6], 'imagen_posicion' => '50% 50%', 'activo' => '1',
        ])->assertRedirect(route('admin.retos.index'));
        $this->assertSame('Hamburguesa Mega', $reto->fresh()->nombre);
        $this->assertSame([5, 6], $reto->fresh()->dias);
        $this->assertEquals(45, (float) $reto->fresh()->adelanto); // ignora el adelanto enviado y usa el 50%

        $this->patch(route('admin.retos.toggle', $reto));
        $this->assertFalse($reto->fresh()->activo);
        $this->get('/')->assertDontSee('Hamburguesa Mega');

        $this->get('/admin/platos')->assertOk()->assertSee('1 Pollo a la brasa')->assertSee('Sin chaufa');
        $this->get('/admin/platos/create')->assertOk();
        $this->get('/admin/configuracion')->assertOk();
        $this->put('/admin/configuracion', [
            'whatsapp' => '969866679', 'hora_inicio_retos' => 14, 'hora_fin_retos' => 20,
            'anticipacion_dias' => 1, 'cupos_por_hora' => 3,
        ])->assertSessionHasNoErrors();
        $this->post('/admin/locales', ['nombre' => 'Principal', 'direccion' => 'Jr. Dragón 123']);
        $this->get('/')->assertSee('Jr. Dragón 123');
    }
}