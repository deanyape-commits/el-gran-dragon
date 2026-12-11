<?php

namespace Tests\Feature;

use App\Models\Reserva;
use App\Models\Reto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** El cliente paga el 50% restante desde la web y el restaurante lo verifica en el panel. */
class PagoSaldoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function reserva(string $estado = 'confirmada', $fecha = null): Reserva
    {
        $reto = Reto::first();

        return Reserva::create([
            'reto_id' => $reto->id, 'nombres' => 'Ana', 'apellidos' => 'Quispe', 'celular' => '987654321',
            'fecha' => ($fecha ?? today())->toDateString(), 'hora' => '16:00',
            'monto_total' => $reto->inscripcion, 'adelanto' => $reto->adelanto, 'adelanto_metodo' => 'yape',
            'comprobante' => 'comprobantes/adelanto.jpg', 'estado' => $estado,
            'acepta_bases' => true, 'acepta_privacidad' => true,
            'confirmada_at' => $estado === 'confirmada' ? now() : null,
        ]);
    }

    private function captura(): UploadedFile
    {
        return UploadedFile::fake()->image('yape-saldo.jpg', 400, 800);
    }

    public function test_flujo_completo_pagar_verificar_y_listo_para_el_reto(): void
    {
        $r = $this->reserva();
        $pagina = route('reservas.confirmacion', $r->token);

        // 1. El cliente ve el formulario para pagar el saldo el día del reto
        $this->get($pagina)->assertOk()->assertSee('Paga tu saldo aquí')->assertSee(soles($r->saldo));
        $firmaAntes = $this->getJson(route('reservas.estado', $r->token))->json('firma');

        // 2. Sube el comprobante
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'plin', 'saldo_comprobante' => $this->captura()])
            ->assertRedirect($pagina);
        $r->refresh();
        $this->assertTrue($r->saldo_por_verificar);
        $this->assertSame('plin', $r->saldo_metodo);
        Storage::disk('local')->assertExists($r->saldo_comprobante);
        $this->get($pagina)->assertSee('Pago enviado')->assertSee('Comprobante del saldo recibido')->assertDontSee('Paga tu saldo aquí');
        // La página del cliente detecta el cambio (se actualiza sola)
        $this->assertNotSame($firmaAntes, $this->getJson(route('reservas.estado', $r->token))->json('firma'));

        // 3. Aparece de inmediato en el panel
        $this->actingAs(User::first());
        $novedades = $this->getJson(route('admin.novedades'))->assertOk();
        $this->assertSame(1, $novedades->json('saldos'));
        $this->assertSame('saldo', $novedades->json('items.0.tipo'));
        $this->assertStringContainsString($r->codigo, $novedades->json('items.0.texto'));
        $this->get(route('admin.reservas.index'))->assertSee('Saldo por verificar');
        $this->get(route('admin.reservas.show', $r))->assertSee('El cliente pagó el saldo desde la web')->assertSee('Verificar pago');
        $this->get(route('admin.reservas.comprobante-saldo', $r))->assertOk();

        // 4. El admin verifica: listo para el reto
        $this->patch(route('admin.reservas.saldo.verificar', $r))->assertSessionHas('whatsapp');
        $r->refresh();
        $this->assertSame('lista', $r->estado);
        $this->assertNotNull($r->saldo_pagado_at);
        $this->assertEquals($r->monto_total, $r->total_pagado);
        $this->assertSame(0, $this->getJson(route('admin.novedades'))->json('saldos'));

        // 5. El cliente lo ve en su página
        auth()->logout();
        $this->get($pagina)->assertSee('Verificado · Listo para empezar el reto')->assertSee('¡Pago verificado!');

        // Ya no puede volver a pagar
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => $this->captura()])
            ->assertSessionHasErrors('saldo');
    }

    public function test_al_confirmar_se_abre_whatsapp_con_el_enlace_para_pagar(): void
    {
        $r = $this->reserva('pendiente');
        $enlace = route('reservas.confirmacion', $r->token);
        $this->assertStringContainsString($enlace, $r->load('reto')->mensajeConfirmacion());

        $this->actingAs(User::first());
        // El botón de confirmar ya lleva el WhatsApp del cliente con el mensaje y el enlace
        $this->get(route('admin.reservas.show', $r))->assertSee('Confirmar y enviar por WhatsApp')
            ->assertSee('data-whatsapp="https://wa.me/51987654321?text=', false)
            ->assertSee(rawurlencode($enlace), false);

        $this->patch(route('admin.reservas.confirmar', $r))->assertSessionHas('whatsapp_abierto', true)
            ->assertSessionHas('whatsapp', fn ($url) => str_contains($url, rawurlencode($enlace)));
        $this->assertSame('confirmada', $r->refresh()->estado);
    }

    public function test_admin_rechaza_y_el_cliente_reenvia(): void
    {
        $r = $this->reserva();
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => $this->captura()]);
        $primero = $r->refresh()->saldo_comprobante;

        $this->actingAs(User::first());
        $this->patch(route('admin.reservas.saldo.rechazar', $r), ['saldo_rechazo' => 'El monto no coincide.']);
        $r->refresh();
        $this->assertSame('confirmada', $r->estado);
        $this->assertFalse($r->saldo_por_verificar);
        auth()->logout();

        $this->get(route('reservas.confirmacion', $r->token))->assertSee('El monto no coincide.')->assertSee('Paga tu saldo aquí');

        // Reenvía: reemplaza el comprobante anterior
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => $this->captura()]);
        $r->refresh();
        $this->assertTrue($r->saldo_por_verificar);
        $this->assertNull($r->saldo_rechazo);
        Storage::disk('local')->assertMissing($primero);
    }

    public function test_reglas_y_validaciones(): void
    {
        // Antes del día del reto: aún no puede pagar el saldo
        $futura = $this->reserva('confirmada', today()->addDays(3));
        $this->get(route('reservas.confirmacion', $futura->token))->assertSee('podrás pagar aquí el saldo')->assertDontSee('id="form-saldo"', false);
        $this->post(route('reservas.saldo', $futura->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => $this->captura()])->assertSessionHasErrors('saldo');

        // Con el adelanto aún sin validar tampoco
        $pendiente = $this->reserva('pendiente');
        $this->post(route('reservas.saldo', $pendiente->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => $this->captura()])->assertSessionHasErrors('saldo');

        // Comprobante obligatorio y método válido
        $r = $this->reserva();
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'bitcoin'])->assertSessionHasErrors(['saldo_metodo', 'saldo_comprobante']);
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('saldo_comprobante');

        // No se puede enviar dos veces mientras se verifica
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => $this->captura()])->assertSessionHasNoErrors();
        $this->post(route('reservas.saldo', $r->token), ['saldo_metodo' => 'yape', 'saldo_comprobante' => $this->captura()])->assertSessionHasErrors('saldo');

        // Sin sesión de admin no se ve el comprobante ni las novedades, ni se puede verificar
        $this->get(route('admin.reservas.comprobante-saldo', $r))->assertRedirect(route('admin.login'));
        $this->get(route('admin.novedades'))->assertRedirect(route('admin.login'));
        $this->patch(route('admin.reservas.saldo.verificar', $r))->assertRedirect(route('admin.login'));
        $this->assertSame('confirmada', $r->refresh()->estado);

        // Verificar solo aplica a un pago enviado por la web
        $this->actingAs(User::first());
        $this->patch(route('admin.reservas.saldo.verificar', $futura))->assertStatus(422);

        // El cobro en caja sigue funcionando
        $this->patch(route('admin.reservas.saldo', $futura), ['saldo_metodo' => 'efectivo']);
        $this->assertSame('lista', $futura->refresh()->estado);
    }
}
