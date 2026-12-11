@extends('layouts.admin')

@section('titulo', 'Salón de la Fama')

@section('contenido')
<div class="topbar">
    <div><h1>Salón de la Fama</h1><p>Ganadores con sus datos completos. <b>Solo visible para el administrador</b>: en la web pública aparecen sin nombre.</p></div>
    <a href="{{ route('home') }}#salon" target="_blank" class="btn btn-light"><i class="ti ti-external-link"></i> Ver cómo se ve en la web</a>
</div>

<div class="kpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:18px">
    <div class="kpi"><span>Ganadores</span><b>{{ $total }}</b></div>
    <div class="kpi"><span>Premios entregados</span><b>{{ soles($premios) }}</b></div>
</div>

<form class="filters" method="GET">
    <input name="q" value="{{ request('q') }}" placeholder="Buscar por nombre, celular o código">
    <select name="reto" onchange="this.form.submit()">
        <option value="">Todos los retos</option>
        @foreach ($retos as $reto)
            <option value="{{ $reto->id }}" @selected(request('reto') == $reto->id)>{{ $reto->nombre }}</option>
        @endforeach
    </select>
    <button class="btn btn-dark"><i class="ti ti-search"></i> Buscar</button>
    @if (request()->hasAny(['q', 'reto']))<a href="{{ route('admin.salon.index') }}" class="btn btn-light">Limpiar</a>@endif
</form>

<div class="card" style="padding:8px">
    @if ($ganadores->isEmpty())
        <div class="vacio-msg"><i class="ti ti-crown"></i>Todavía no hay ganadores. Cuando registres «Ganó» en una reserva, aparecerá aquí.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ganador</th><th>DNI</th><th>Reto</th><th>Tiempo</th><th>Fecha</th><th>Premio</th><th></th></tr></thead>
                <tbody>
                @foreach ($ganadores as $g)
                    <tr>
                        <td class="cli"><b><i class="ti ti-trophy" style="color:var(--accent)"></i> {{ $g->nombre_completo }}</b><small>{{ $g->celular }} · {{ $g->codigo }}</small></td>
                        <td>{{ $g->dni ?: '—' }}</td>
                        <td>{{ $g->reto->nombre }}</td>
                        <td>{{ $g->tiempo_logrado ?: '—' }}</td>
                        <td>{{ $g->fecha->format('d/m/Y') }}</td>
                        <td>{{ soles($g->reto->premio) }}</td>
                        <td><a href="{{ route('admin.reservas.show', $g) }}" class="btn btn-light btn-sm">Ver</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $ganadores->links() }}
    @endif
</div>
@endsection
