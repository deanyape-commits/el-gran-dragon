<?php

namespace App\Http\Controllers;

use App\Mail\ReservaNueva;
use App\Models\Ajuste;
use App\Models\Reserva;
use App\Models\Reto;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReservaController extends Controller
{
    public function create(Request $request)
    {
        // Solo los retos que ya tienen días disponibles se pueden reservar
        $retos = Reto::activos()->get()->filter(fn ($r) => $r->tiene_dias)->values();
        $elegido =$retos->firstWhere('id', (int) old('reto_id', $request->query('reto'))) ?? $retos->first();

        return view('reservas.create', [
            'retos' => $retos,
            'elegido' => $elegido,
            'horas' => Ajuste::horasRetos(),
            'metodosAdelanto' => Ajuste::metodosAdelanto(),
            'fechaMinima' => now()->addDays((int) ajuste('anticipacion_dias', 1))->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $fechaMinima = now()->startOfDay()->addDays((int) ajuste('anticipacion_dias', 1));

        $datos = $request->validate([
            'reto_id' => ['required', Rule::exists('retos', 'id')->where('activo', true)],
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'celular' => ['required', 'regex:/^9\d{8}$/'],
            'dni' => ['nullable', 'digits:8'],
            'fecha' => ['required', 'date', 'after_or_equal:'.$fechaMinima->toDateString()],
            'hora' => ['required', Rule::in(Ajuste::horasRetos())],
            'adelanto_metodo' => ['required', Rule::in(array_keys(Ajuste::metodosAdelanto()))],
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'acepta_bases' => ['accepted'],
            'acepta_privacidad' => ['accepted'],
        ], [
            'celular.regex' => 'El celular debe tener 9 dígitos y empezar con 9.',
            'fecha.after_or_equal' => 'Las reservas se hacen con al menos '.ajuste('anticipacion_dias', 1).' día(s) de anticipación.',
        ], [
            'celular' => 'el celular',
            'adelanto_metodo' => 'el método de pago',
        ]);

        $reto = Reto::findOrFail($datos['reto_id']);
        $fecha = Carbon::parse($datos['fecha']);

        if (! $reto->tiene_dias) {
            return back()->withInput()->withErrors(['reto_id' => "El reto {$reto->nombre} todavía no tiene días disponibles."]);
        }

        if (! $reto->permiteDia($fecha->dayOfWeek)) {
            return back()->withInput()->withErrors([
                'fecha' => "El reto {$reto->nombre} solo está disponible los {$reto->dias_texto}.",
            ]);
        }

        $ocupados = Reserva::whereDate('fecha', $fecha)
            ->where('hora', $datos['hora'])
            ->whereIn('estado', Reserva::ESTADOS_ACTIVOS)
            ->count();

        if ($ocupados >= (int) ajuste('cupos_por_hora', 2)) {
            return back()->withInput()->withErrors([
                'hora' => 'Ese horario ya está lleno. Por favor elige otra hora.',
            ]);
        }

        $ruta = $request->file('comprobante')->store('comprobantes', 'local');

        $reserva = Reserva::create([
            'reto_id' => $reto->id,
            'nombres' => $datos['nombres'],
            'apellidos' => $datos['apellidos'],
            'celular' => $datos['celular'],
            'dni' => $datos['dni'] ?? null,
            'fecha' => $fecha->toDateString(),
            'hora' => $datos['hora'],
            'monto_total' => $reto->inscripcion,
            'adelanto' => $reto->adelanto,
            'adelanto_metodo' => $datos['adelanto_metodo'],
            'comprobante' => $ruta,
            'estado' => 'pendiente',
            'acepta_bases' => true,
            'acepta_privacidad' => true,
            'acepta_publicar' => $request->boolean('acepta_publicar'),
        ]);

        // Aviso por correo al negocio (después de responder al cliente, para que no espere al envío)
        if ($correoNegocio = ajuste('email')) {
            defer(function () use ($reserva, $correoNegocio) {
                try {
                    Mail::to($correoNegocio)->send(new ReservaNueva($reserva->load('reto')));
                } catch (\Throwable $e) {
                    Log::error('No se pudo enviar el aviso de la reserva '.$reserva->codigo.': '.$e->getMessage());
                }
            });
        }

        return redirect()->route('reservas.confirmacion', $reserva->token);
    }

    /** Horas libres para un reto en una fecha (usado por el formulario en tiempo real). */
    public function disponibilidad(Request $request)
    {
        $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
            'reto_id' => ['required', 'integer'],
        ]);

        $reto = Reto::where('activo', true)->find($request->integer('reto_id'));
        if (! $reto) {
            return response()->json(['disponible' => false, 'mensaje' => 'Este reto no está disponible.']);
        }

        $fecha = Carbon::parse($request->fecha)->startOfDay();
        $anticipacion = (int) ajuste('anticipacion_dias', 1);

        if ($fecha->lt(now()->startOfDay()->addDays($anticipacion))) {
            return response()->json(['disponible' => false, 'mensaje' => "Las reservas se hacen con al menos {$anticipacion} día(s) de anticipación."]);
        }
        if (! $reto->tiene_dias) {
            return response()->json(['disponible' => false, 'mensaje' => 'Este reto todavía no tiene días disponibles.']);
        }
        if (! $reto->permiteDia($fecha->dayOfWeek)) {
            return response()->json(['disponible' => false, 'mensaje' => "Este reto solo está disponible los {$reto->dias_texto}."]);
        }

        $cupos = (int) ajuste('cupos_por_hora', 2);
        $ocupadas = Reserva::whereDate('fecha', $fecha)
            ->whereIn('estado', Reserva::ESTADOS_ACTIVOS)
            ->selectRaw('hora, count(*) as total')->groupBy('hora')
            ->pluck('total', 'hora');

        $horas = collect(Ajuste::horasRetos())->map(fn ($h) => [
            'hora' => $h,
            'libres' => max(0, $cupos - (int) ($ocupadas[$h] ?? 0)),
        ])->values();

        return response()->json([
            'disponible' => $horas->sum('libres') > 0,
            'mensaje' => $horas->sum('libres') > 0 ? null : 'Ese día ya está completo. Prueba con otra fecha.',
            'fecha_texto' => ucfirst($fecha->translatedFormat('l j \d\e F')),
            'horas' => $horas,
        ]);
    }

    public function confirmacion(string $token)
    {
        $reserva = Reserva::with('reto')->where('token', $token)->firstOrFail();

        return view('reservas.confirmacion', [
            'reserva' => $reserva,
            'metodosSaldo' => Ajuste::metodosAdelanto(),
        ]);
    }

    /** El cliente paga el 50% restante (Yape/Plin/transferencia) y sube el comprobante desde su página de reserva. */
    public function pagarSaldo(Request $request, string $token)
    {
        $reserva = Reserva::where('token', $token)->firstOrFail();

        if (! $reserva->puede_pagar_saldo) {
            $motivo = match (true) {
                $reserva->saldo_por_verificar => 'Ya recibimos tu comprobante: el restaurante lo está verificando.',
                $reserva->estado === 'pendiente' => 'Primero el restaurante debe validar tu adelanto.',
                $reserva->estado === 'confirmada' => 'Podrás pagar el saldo desde aquí el día de tu reto.',
                default => 'Esta reserva ya no tiene saldo por pagar.',
            };

            return redirect()->route('reservas.confirmacion', $token)->withErrors(['saldo' => $motivo]);
        }

        $datos = $request->validate([
            'saldo_metodo' => ['required', Rule::in(array_keys(Ajuste::metodosAdelanto()))],
            'saldo_comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'saldo_comprobante.required' => 'Sube la captura o el voucher de tu pago.',
            'saldo_comprobante.mimes' => 'El comprobante debe ser una imagen (JPG, PNG) o un PDF.',
            'saldo_comprobante.max' => 'El comprobante no debe pesar más de 5 MB.',
        ], ['saldo_metodo' => 'el método de pago']);

        // Si había un comprobante rechazado antes, se reemplaza
        $anterior = $reserva->saldo_comprobante;
        $reserva->update([
            'saldo_comprobante' => $request->file('saldo_comprobante')->store('comprobantes', 'local'),
            'saldo_metodo' => $datos['saldo_metodo'],
            'saldo_reportado_at' => now(),
            'saldo_rechazo' => null,
        ]);
        if ($anterior) {
            Storage::disk('local')->delete($anterior);
        }

        return redirect()->route('reservas.confirmacion', $token)->with('saldo_enviado', true);
    }

    /** Estado de la reserva para que la página del cliente se actualice sola cuando el restaurante verifica. */
    public function estado(string $token)
    {
        $reserva = Reserva::where('token', $token)->firstOrFail();

        return response()->json(['firma' => $reserva->firma_estado], 200, ['Cache-Control' => 'no-store']);
    }
}
