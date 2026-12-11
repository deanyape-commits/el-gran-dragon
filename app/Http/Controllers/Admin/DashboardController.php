<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reclamo;
use App\Models\Reserva;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $inicioMes = now()->startOfMonth();
        $inicioMesAnterior = now()->subMonthNoOverflow()->startOfMonth();
        $finMesAnterior = now()->subMonthNoOverflow()->endOfMonth();

        // Cobrado = adelantos validados + saldos cobrados en el local
        $cobrado = function ($desde, $hasta) {
            $adelantos = Reserva::whereNotNull('confirmada_at')->whereBetween('confirmada_at', [$desde, $hasta])->sum('adelanto');
            $saldos = Reserva::whereNotNull('saldo_pagado_at')->whereBetween('saldo_pagado_at', [$desde, $hasta])
                ->selectRaw('COALESCE(SUM(monto_total - adelanto), 0) as total')->value('total');

            return (float) $adelantos + (float) $saldos;
        };
        $adelantosMes = $cobrado($inicioMes, now());
        $adelantosMesAnterior = $cobrado($inicioMesAnterior, $finMesAnterior);

        $jugadosMes = Reserva::where('estado', 'completada')->where('fecha', '>=', $inicioMes->toDateString());

        return view('admin.dashboard', [
            'pendientesCount' => Reserva::where('estado', 'pendiente')->count(),
            'pendientes' => Reserva::with('reto')->where('estado', 'pendiente')->oldest()->take(6)->get(),
            'hoy' => Reserva::with('reto')->whereDate('fecha', today())
                ->whereIn('estado', ['pendiente', 'confirmada', 'lista', 'completada'])->orderBy('hora')->get(),
            'adelantosMes' => $adelantosMes,
            'variacion' => $adelantosMesAnterior > 0 ? round(($adelantosMes - $adelantosMesAnterior) / $adelantosMesAnterior * 100) : null,
            'ganadoresMes' => (clone $jugadosMes)->where('resultado', 'gano')->count(),
            'jugadosMes' => $jugadosMes->count(),
            'reclamosPendientes' => Reclamo::whereNull('respondido_at')->count(),
        ]);
    }
}
