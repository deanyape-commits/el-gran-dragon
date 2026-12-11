@extends('layouts.admin')

@section('titulo', 'Libro de Reclamaciones')

@section('contenido')
@php($proximo = $pendientes->sortBy('dias_habiles_restantes')->first())
<div class="topbar">
    <div><h1>Libro de Reclamaciones</h1><p>Plazo legal de respuesta: 15 días hábiles desde la recepción</p></div>
    <a href="{{ route('reclamos.create') }}" target="_blank" class="btn btn-light"><i class="ti ti-external-link"></i> Ver formulario público</a>
</div>

<div class="kpis">
    <div class="kpi {{ $pendientes->count() ? 'alert red' : '' }}"><span>Sin responder</span><b>{{ $pendientes->count() }}</b>
        <small @if ($proximo) style="color:var(--bad)" @endif>
            @if ($proximo)
                {{ $proximo->dias_habiles_restantes < 0 ? 'Hay reclamos vencidos' : 'El próximo vence en '.$proximo->dias_habiles_restantes.' día(s) hábiles' }}
            @else Todo al día @endif
        </small>
    </div>
    <div class="kpi"><span>Respondidos (mes)</span><b>{{ $respondidosMes }}</b><small>&nbsp;</small></div>
    <div class="kpi"><span>Reclamos</span><b>{{ $totalReclamos }}</b><small style="color:var(--muted)">Sobre productos o servicios</small></div>
    <div class="kpi"><span>Quejas</span><b>{{ $totalQuejas }}</b><small style="color:var(--muted)">Sobre la atención</small></div>
</div>

<div class="filters">
    <div class="tabs">
        <a href="{{ route('admin.reclamos.index') }}" @class(['active' => ! request('estado')])>Todos</a>
        <a href="{{ route('admin.reclamos.index', ['estado' => 'pendientes']) }}" @class(['active' => request('estado') === 'pendientes'])>Sin responder</a>
        <a href="{{ route('admin.reclamos.index', ['estado' => 'respondidos']) }}" @class(['active' => request('estado') === 'respondidos'])>Respondidos</a>
    </div>
</div>

<div class="card" style="padding:8px">
    @if ($reclamos->isEmpty())
        <div class="vacio-msg"><i class="ti ti-book-2"></i>No hay hojas de reclamación registradas.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>N.° hoja</th><th>Fecha</th><th>Consumidor</th><th>Tipo</th><th>Bien</th><th>Estado</th><th>Plazo</th><th></th></tr></thead>
                <tbody>
                @foreach ($reclamos as $rc)
                    <tr>
                        <td>{{ $rc->numero }}</td>
                        <td>{{ $rc->created_at->format('d/m/Y') }}</td>
                        <td class="cli"><b>{{ $rc->nombre_completo }}</b><small>{{ $rc->tipo_documento }} {{ $rc->numero_documento }}</small></td>
                        <td>{{ ucfirst($rc->tipo) }}</td>
                        <td style="white-space:normal;max-width:260px">{{ \Illuminate\Support\Str::limit($rc->bien_descripcion, 60) }}</td>
                        <td>@if ($rc->respondido)<span class="badge b-conf">Respondido</span>@else<span class="badge b-pend">Pendiente</span>@endif</td>
                        <td>
                            @if ($rc->respondido)
                                <span class="plazo ok"><i class="ti ti-circle-check"></i> {{ $rc->respondido_at->format('d/m/Y') }}</span>
                            @elseif ($rc->dias_habiles_restantes < 0)
                                <span class="plazo urg"><i class="ti ti-alarm"></i> Vencido</span>
                            @else
                                <span class="plazo {{ $rc->dias_habiles_restantes <= 5 ? 'urg' : 'ok' }}"><i class="ti ti-alarm"></i> {{ $rc->dias_habiles_restantes }} día(s) hábiles</span>
                            @endif
                        </td>
                        <td><a href="{{ route('admin.reclamos.show', $rc) }}" class="btn btn-light btn-sm">{{ $rc->respondido ? 'Ver' : 'Responder' }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $reclamos->links() }}
    @endif
</div>
@endsection
