@extends('layouts.admin')

@section('titulo', 'Resumen')

@section('contenido')
<div class="topbar">
    <div><h1>Resumen</h1><p>{{ ucfirst(now()->translatedFormat('l j \d\e F, Y')) }}</p></div>
    <a href="{{ route('home') }}" target="_blank" class="btn btn-light"><i class="ti ti-external-link"></i> Ver sitio web</a>
</div>

<div class="kpis">
    <a href="{{ route('admin.reservas.index', ['estado' => 'pendiente']) }}" class="kpi {{ $pendientesCount ? 'alert' : '' }}" style="text-decoration:none">
        <span>Por validar</span><b>{{ $pendientesCount }}</b>
        @if ($pendientesCount)
            <small style="color:var(--warn)">{{ $pendientesCount === 1 ? 'Comprobante pendiente' : 'Comprobantes pendientes' }}</small>
        @else
            <small class="neutro">Todo al día</small>
        @endif
    </a>
    <div class="kpi"><span>Retos hoy</span><b>{{ $hoy->count() }}</b>
        <small @class(['neutro' => $hoy->isEmpty()])>{{ $hoy->isEmpty() ? 'Sin retos programados' : $hoy->where('estado', 'confirmada')->count().' por llegar · '.$hoy->where('estado', 'lista')->count().' listos' }}</small>
    </div>
    <div class="kpi"><span>Cobrado en el mes</span><b>{{ soles($adelantosMes) }}</b>
        @if ($variacion !== null)
            <small @if ($variacion < 0) style="color:var(--bad)" @endif>{{ $variacion >= 0 ? '+' : '' }}{{ $variacion }}% vs. mes anterior</small>
        @else
            <small class="neutro">{{ $adelantosMes > 0 ? 'Adelantos y saldos de este mes' : 'Aún sin cobros este mes' }}</small>
        @endif
    </div>
    <div class="kpi"><span>Ganadores (mes)</span><b>{{ $ganadoresMes }}</b><small style="color:var(--muted)">de {{ $jugadosMes }} retos jugados</small></div>
</div>

@if ($reclamosPendientes)
    <div class="alert alert-error"><i class="ti ti-book-2"></i><div>Tienes <strong>{{ $reclamosPendientes }}</strong> reclamo(s) sin responder. El plazo legal es de 15 días hábiles.</div>
        <a href="{{ route('admin.reclamos.index') }}" class="btn btn-light btn-sm">Ver reclamos</a>
    </div>
@endif

<div class="grid-2">
    <div class="card">
        <h3>Pendientes de validar <a href="{{ route('admin.reservas.index', ['estado' => 'pendiente']) }}">Ver todas →</a></h3>
        @if ($pendientes->isEmpty())
            <div class="vacio-msg"><i class="ti ti-circle-check"></i>No hay comprobantes por validar.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Cliente</th><th>Reto</th><th>Fecha</th><th>Adelanto</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($pendientes as $r)
                        <tr>
                            <td class="cli"><b>{{ $r->nombre_completo }}</b><small>{{ $r->celular }}</small></td>
                            <td>{{ $r->reto->nombre }}</td>
                            <td>{{ $r->fecha_texto }}</td>
                            <td>{{ soles($r->adelanto) }}</td>
                            <td><a href="{{ route('admin.reservas.show', $r) }}" class="btn btn-light btn-sm">Revisar</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <h3>Agenda de hoy</h3>
        @if ($hoy->isEmpty())
            <div class="vacio-msg"><i class="ti ti-calendar"></i>No hay retos programados para hoy.</div>
        @else
            <div class="agenda">
                @foreach ($hoy as $r)
                    <a href="{{ route('admin.reservas.show', $r) }}" class="slot" style="text-decoration:none">
                        <span class="hora">{{ str_replace(':00 ', ' ', hora_ampm($r->hora)) }}</span>
                        <div><b>{{ $r->nombre_completo }}</b><small>{{ $r->reto->nombre }} · {{ $r->estado_texto }}</small></div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
