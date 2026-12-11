@extends('layouts.admin')

@section('titulo', 'Reservas')

@section('contenido')
<div class="topbar">
    <div><h1>Reservas</h1><p>Valida comprobantes, confirma y registra resultados</p></div>
    <a href="{{ route('admin.reservas.exportar', request()->query()) }}" class="btn btn-light"><i class="ti ti-file-spreadsheet"></i> Exportar a Excel (CSV)</a>
</div>

<form class="filters" method="GET">
    <div class="tabs">
        <a href="{{ route('admin.reservas.index', request()->except('estado', 'page')) }}" @class(['active' => ! request('estado')])>Todas</a>
        @foreach (\App\Models\Reserva::ESTADOS as $clave => $texto)
            <a href="{{ route('admin.reservas.index', array_merge(request()->except('page'), ['estado' => $clave])) }}" @class(['active' => request('estado') === $clave])>
                {{ $texto }}@if ($conteos[$clave] ?? 0) ({{ $conteos[$clave] }})@endif
            </a>
        @endforeach
    </div>
    @if (request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
    <input name="q" value="{{ request('q') }}" placeholder="Buscar por nombre, celular o código">
    <select name="reto" onchange="this.form.submit()">
        <option value="">Todos los retos</option>
        @foreach ($retos as $reto)
            <option value="{{ $reto->id }}" @selected(request('reto') == $reto->id)>{{ $reto->nombre }}</option>
        @endforeach
    </select>
    <input type="date" name="fecha" value="{{ request('fecha') }}" style="min-width:auto" onchange="this.form.submit()">
    <button class="btn btn-dark"><i class="ti ti-search"></i> Buscar</button>
    @if (request()->hasAny(['q', 'reto', 'fecha']))
        <a href="{{ route('admin.reservas.index', request()->only('estado')) }}" class="btn btn-light">Limpiar</a>
    @endif
</form>

<div class="card" style="padding:8px">
    @if ($reservas->isEmpty())
        <div class="vacio-msg"><i class="ti ti-calendar-off"></i>No hay reservas con estos filtros.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Código</th><th>Cliente</th><th>Reto</th><th>Fecha y hora</th><th>Adelanto</th><th>Estado</th><th>Resultado</th><th></th></tr></thead>
                <tbody>
                @foreach ($reservas as $r)
                    <tr>
                        <td>{{ $r->codigo }}</td>
                        <td class="cli"><b>{{ $r->nombre_completo }}</b><small>{{ $r->celular }}</small></td>
                        <td>{{ $r->reto->nombre }}</td>
                        <td>{{ $r->fecha_texto }}</td>
                        <td>{{ soles($r->adelanto) }}</td>
                        <td>@if ($r->saldo_por_verificar)<span class="badge b-pend badge-alerta"><i class="ti ti-bell-ringing"></i> Saldo por verificar</span>@else<span class="badge {{ $r->estado_clase }}">{{ $r->estado_texto }}</span>@endif</td>
                        <td>
                            @if ($r->resultado === 'gano')<span class="badge b-gano"><i class="ti ti-trophy"></i> Ganó{{ $r->tiempo_logrado ? ' · '.$r->tiempo_logrado : '' }}</span>
                            @elseif ($r->resultado === 'perdio')<span class="badge b-rech">No logró{{ $r->tiempo_logrado ? ' · '.$r->tiempo_logrado : '' }}</span>
                            @else — @endif
                        </td>
                        <td><a href="{{ route('admin.reservas.show', $r) }}" class="btn btn-light btn-sm">{{ $r->estado === 'pendiente' || $r->saldo_por_verificar ? 'Revisar' : 'Ver' }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $reservas->links() }}
    @endif
</div>
@endsection
