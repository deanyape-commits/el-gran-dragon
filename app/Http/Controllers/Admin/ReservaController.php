<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reserva;
use App\Models\Reto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReservaController extends Controller
{
    private function filtrar(Request $request)
    {
        return Reserva::with('reto')
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('reto'), fn ($q) => $q->where('reto_id', $request->reto))
            ->when($request->filled('fecha'), fn ($q) => $q->whereDate('fecha', $request->fecha))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('nombres', 'like', $t)->orWhere('apellidos', 'like', $t)
                    ->orWhere('celular', 'like', $t)->orWhere('codigo', 'like', $t));
            });
    }

    public function index(Request $request)
    {
        $reservas = $this->filtrar($request)
            // Primero lo que requiere acción: pagos del saldo por verificar y reservas por validar
            ->orderByRaw("CASE WHEN estado = 'confirmada' AND saldo_reportado_at IS NOT NULL AND saldo_pagado_at IS NULL THEN 0 WHEN estado = 'pendiente' THEN 1 ELSE 2 END")
            ->orderByDesc('fecha')->orderByDesc('hora')
            ->paginate(20)->withQueryString();

        $conteos = Reserva::selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return view('admin.reservas.index', [
            'reservas' => $reservas,
            'conteos' => $conteos,
            'retos' => Reto::orderBy('orden')->get(['id', 'nombre']),
        ]);
    }

    public function exportar(Request $request)
    {
        $reservas = $this->filtrar($request)->orderByDesc('fecha')->get();

        return response()->streamDownload(function () use ($reservas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea las tildes
            fputcsv($out, ['Código', 'Cliente', 'Celular', 'DNI', 'Reto', 'Fecha', 'Hora', 'Total', 'Adelanto (50%)', 'Método adelanto', 'Saldo (50%)', 'Saldo pagado', 'Método saldo', 'Estado', 'Resultado', 'Tiempo', 'Registrada'], ';');
            foreach ($reservas as $r) {
                fputcsv($out, [
                    $r->codigo, $r->nombre_completo, $r->celular, $r->dni, $r->reto->nombre,
                    $r->fecha->format('d/m/Y'), hora_ampm($r->hora), $r->monto_total, $r->adelanto, $r->adelanto_metodo_texto, $r->saldo,
                    $r->pagado_completo ? 'Sí' : 'No', $r->pagado_completo ? $r->saldo_metodo_texto : '',
                    $r->estado_texto, $r->resultado === 'gano' ? 'Ganó' : ($r->resultado === 'perdio' ? 'No logró' : ''),
                    $r->tiempo_logrado, $r->created_at->format('d/m/Y H:i'),
                ], ';');
            }
            fclose($out);
        }, 'reservas-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Reserva $reserva)
    {
        $reserva->load('reto');

        return view('admin.reservas.show', compact('reserva'));
    }

    public function comprobante(Reserva $reserva)
    {
        abort_unless(Storage::disk('local')->exists($reserva->comprobante), 404);

        return response()->file(Storage::disk('local')->path($reserva->comprobante));
    }

    public function confirmar(Reserva $reserva)
    {
        abort_unless($reserva->estado === 'pendiente', 422);

        $reserva->update(['estado' => 'confirmada', 'confirmada_at' => now()]);

        return redirect()->route('admin.reservas.show', $reserva)
            ->with('ok', "Reserva {$reserva->codigo} confirmada.")
            ->with('whatsapp', whatsapp_url($reserva->celular, $reserva->load('reto')->mensajeConfirmacion()))
            ->with('whatsapp_abierto', true);
    }

    public function rechazar(Request $request, Reserva $reserva)
    {
        abort_unless($reserva->estado === 'pendiente', 422);

        $datos = $request->validate(['nota_admin' => ['nullable', 'string', 'max:500']]);
        $reserva->update(['estado' => 'rechazada', 'nota_admin' => $datos['nota_admin'] ?? null]);

        return redirect()->route('admin.reservas.show', $reserva)
            ->with('ok', "Reserva {$reserva->codigo} rechazada.")
            ->with('whatsapp', whatsapp_url($reserva->celular, $reserva->mensajeRechazo()));
    }

    /** El cliente llegó y pagó el 50% restante: queda listo para el reto. */
    public function cobrarSaldo(Request $request, Reserva $reserva)
    {
        abort_unless($reserva->estado === 'confirmada', 422);

        $datos = $request->validate([
            'saldo_metodo' => ['required', 'in:'.implode(',', array_keys(Reserva::METODOS_PAGO))],
        ], [], ['saldo_metodo' => 'el método de pago']);

        $reserva->update([
            'estado' => 'lista',
            'saldo_pagado_at' => now(),
            'saldo_metodo' => $datos['saldo_metodo'],
        ]);

        return redirect()->route('admin.reservas.show', $reserva)
            ->with('ok', 'Saldo de '.soles($reserva->saldo).' cobrado. '.$reserva->nombre_completo.' está listo para el reto.');
    }

    /** Comprobante del saldo que el cliente subió desde la web. */
    public function comprobanteSaldo(Reserva $reserva)
    {
        abort_unless($reserva->saldo_comprobante && Storage::disk('local')->exists($reserva->saldo_comprobante), 404);

        return response()->file(Storage::disk('local')->path($reserva->saldo_comprobante));
    }

    /** El restaurante comprobó en su app el pago del saldo enviado desde la web: verificado y listo para el reto. */
    public function verificarSaldo(Reserva $reserva)
    {
        abort_unless($reserva->saldo_por_verificar, 422);

        $reserva->update(['estado' => 'lista', 'saldo_pagado_at' => now(), 'saldo_rechazo' => null]);

        return redirect()->route('admin.reservas.show', $reserva)
            ->with('ok', 'Pago de '.soles($reserva->saldo).' verificado. '.$reserva->nombre_completo.' está listo para empezar el reto.')
            ->with('whatsapp', whatsapp_url($reserva->celular, $reserva->load('reto')->mensajeSaldoVerificado()))
            ->with('whatsapp_abierto', true);
    }

    /** El pago del saldo no aparece o no coincide: el cliente puede volver a enviarlo o pagar en caja. */
    public function rechazarSaldo(Request $request, Reserva $reserva)
    {
        abort_unless($reserva->saldo_por_verificar, 422);

        $datos = $request->validate(['saldo_rechazo' => ['nullable', 'string', 'max:300']]);
        $reserva->update([
            'saldo_reportado_at' => null,
            'saldo_metodo' => null,
            'saldo_rechazo' => $datos['saldo_rechazo'] ?: 'El pago no aparece en nuestra cuenta o el monto no coincide.',
        ]);

        return redirect()->route('admin.reservas.show', $reserva)
            ->with('ok', 'Comprobante del saldo rechazado. El cliente verá el motivo en su página y podrá enviarlo de nuevo.');
    }

    /**
     * Novedades para el panel (se consulta cada pocos segundos):
     * reservas nuevas por validar y pagos de saldo enviados desde la web por verificar.
     */
    public function novedades()
    {
        $pendientes = Reserva::where('estado', 'pendiente')->get(['id', 'codigo', 'nombres', 'apellidos', 'created_at']);
        $saldos = Reserva::where('estado', 'confirmada')->whereNotNull('saldo_reportado_at')->whereNull('saldo_pagado_at')
            ->get(['id', 'codigo', 'nombres', 'apellidos', 'adelanto', 'monto_total', 'saldo_reportado_at']);

        $item = fn (Reserva $r, string $tipo) => [
            'clave' => $tipo.'-'.$r->id.'-'.($tipo === 'saldo' ? $r->saldo_reportado_at->timestamp : $r->created_at->timestamp),
            'tipo' => $tipo,
            'texto' => $tipo === 'saldo'
                ? "{$r->codigo} · {$r->nombre_completo} pagó el saldo de ".soles($r->saldo)
                : "{$r->codigo} · Nueva reserva de {$r->nombre_completo}",
            'url' => route('admin.reservas.show', $r),
        ];

        return response()->json([
            'reservas' => $pendientes->count() + $saldos->count(),
            'saldos' => $saldos->count(),
            // Cambia cuando cualquier reserva cambia: las pantallas de reservas se actualizan solas
            'version' => (string) Reserva::max('updated_at').'|'.Reserva::count(),
            'items' => $saldos->map(fn ($r) => $item($r, 'saldo'))->concat($pendientes->map(fn ($r) => $item($r, 'reserva')))->values(),
        ], 200, ['Cache-Control' => 'no-store']);
    }

    /** Marca que el cliente no llegó (antes de pagar el saldo). */
    public function noAsistio(Reserva $reserva)
    {
        abort_unless($reserva->estado === 'confirmada', 422);

        $reserva->update(['estado' => 'no_asistio']);

        return redirect()->route('admin.reservas.show', $reserva)->with('ok', 'Reserva marcada como no asistida.');
    }

    public function resultado(Request $request, Reserva $reserva)
    {
        // Solo se registra el resultado cuando el pago está completo
        abort_unless(in_array($reserva->estado, ['lista', 'completada']), 422);

        $datos = $request->validate([
            'resultado' => ['required', 'in:gano,perdio'],
            'tiempo_logrado' => ['nullable', 'string', 'max:20'],
            'nota_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $reserva->update([
            'estado' => 'completada',
            'resultado' => $datos['resultado'],
            'tiempo_logrado' => $datos['tiempo_logrado'] ?? null,
            'nota_admin' => $datos['nota_admin'] ?? $reserva->nota_admin,
        ]);

        return redirect()->route('admin.reservas.show', $reserva)->with('ok', 'Resultado registrado.');
    }
}
