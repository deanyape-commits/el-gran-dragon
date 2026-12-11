@extends('layouts.publico')

@section('titulo', 'Bases y condiciones de los retos — El Gran Dragón')

@php($retos = \App\Models\Reto::activos()->get())

@section('contenido')
<header class="legal-hero">
  <div class="container">
    <div class="crumbs"><a href="{{ route('home') }}">Inicio</a><i class="ti ti-chevron-right"></i><span>Bases de los retos</span></div>
    <h1>Bases y condiciones de los retos</h1>
    <p>Reglas oficiales para participar en los retos de El Gran Dragón. Al reservar, el participante declara haberlas leído y aceptado.</p>
  </div>
</header>

<div class="container legal-layout">
  <aside class="toc">
    <b>Contenido</b>
    <a href="#generales">1. Condiciones generales</a>
    <a href="#reservas">2. Reservas y pagos</a>
    <a href="#cancelaciones">3. Cancelaciones y reprogramación</a>
    <a href="#reglas">4. Reglas durante el reto</a>
    <a href="#descalificacion">5. Descalificación</a>
    <a href="#especificas">6. Reglas por reto</a>
    <a href="#premio">7. Entrega del premio</a>
    <a href="#salud">8. Salud y responsabilidad</a>
    <a href="#imagen">9. Uso de imagen</a>
  </aside>

  <article class="prose">
    <div class="callout draft"><i class="ti ti-alert-triangle"></i><div><strong>Borrador para revisión.</strong> Las reglas marcadas con <span class="confirmar">Por confirmar</span> son una propuesta y el restaurante debe validarlas. El resto proviene de los afiches oficiales.</div></div>

    <h2 id="generales"><i class="ti ti-info-circle"></i>1. Condiciones generales</h2>
    <ul>
      <li>Los retos se realizan en los días indicados para cada uno, <strong>de {{ hora_ampm(str_pad($ajustes['hora_inicio_retos'], 2, '0', STR_PAD_LEFT).':00') }} a {{ hora_ampm(str_pad($ajustes['hora_fin_retos'] % 24, 2, '0', STR_PAD_LEFT).':00') }}</strong>, solo con reserva previa.</li>
      <li>Pueden participar personas <strong>mayores de 18 años</strong> que presenten su DNI. <span class="confirmar">Por confirmar</span></li>
      <li>El tiempo lo controla el personal del restaurante con un cronómetro visible, desde que se da la señal de inicio.</li>
      <li>Las decisiones del personal encargado del reto son finales. <span class="confirmar">Por confirmar</span></li>
    </ul>

    <h2 id="reservas"><i class="ti ti-calendar-check"></i>2. Reservas y pagos</h2>
    <ul>
      <li>Las reservas se hacen con <strong>al menos {{ $ajustes['anticipacion_dias'] }} día(s) de anticipación</strong>, pagando un adelanto del <strong>50% del costo de inscripción</strong>.</li>
      <li>El adelanto se paga por <strong>Yape o Plin al {{ implode(' ', str_split($ajustes['whatsapp'], 3)) }}</strong>@if ($ajustes['yape_titular']) a nombre de {{ $ajustes['yape_titular'] }}@endif@if (\App\Models\Ajuste::aceptaTransferencia()), o por <strong>transferencia bancaria</strong> a la cuenta {{ $ajustes['banco_nombre'] }} {{ $ajustes['banco_cuenta'] }}@if ($ajustes['banco_cci']) (CCI {{ $ajustes['banco_cci'] }})@endif@endif. El comprobante se adjunta en el formulario de reserva.</li>
      <li>Las transferencias desde otros bancos pueden tardar en reflejarse; la reserva se confirma cuando el abono aparece en la cuenta.</li>
      <li>La reserva queda confirmada solo cuando el restaurante valida el pago y la confirma por WhatsApp.</li>
      <li>Al llegar al local se paga el <strong>50% restante</strong> (efectivo, Yape, Plin o tarjeta). Con el pago completo el participante queda <strong>listo para el reto</strong>; sin el pago completo el reto no puede iniciar.</li>
    </ul>
    <table>
      <thead><tr><th>Reto</th><th>Días</th><th>Inscripción</th><th>Adelanto (50%)</th><th>Al llegar (50%)</th><th>Premio</th></tr></thead>
      <tbody>
        @foreach ($retos as $reto)
          <tr><td>{{ $reto->nombre }}</td><td>{{ $reto->dias_publico }}</td><td>{{ soles($reto->inscripcion) }}</td><td>{{ soles($reto->adelanto) }}</td><td>{{ soles($reto->inscripcion - $reto->adelanto) }}</td><td>{{ soles($reto->premio) }}</td></tr>
        @endforeach
      </tbody>
    </table>

    <h2 id="cancelaciones"><i class="ti ti-calendar-x"></i>3. Cancelaciones y reprogramación</h2>
    <ul>
      <li>Puedes <strong>reprogramar una vez</strong> sin costo avisando con al menos 24 horas de anticipación. <span class="confirmar">Por confirmar</span></li>
      <li>Si no asistes sin avisar, el adelanto <strong>no es reembolsable</strong>. <span class="confirmar">Por confirmar</span></li>
      <li>Hay una tolerancia de <strong>15 minutos</strong> de retraso. Pasado ese tiempo, la reserva se considera no asistida. <span class="confirmar">Por confirmar</span></li>
      <li>Si el restaurante cancela el reto, se devuelve el 100% del adelanto o se reprograma, a elección del cliente.</li>
    </ul>

    <h2 id="reglas"><i class="ti ti-list-check"></i>4. Reglas durante el reto</h2>
    <ul>
      <li>Hay que terminar <strong>todo el contenido del plato</strong> (incluidas papas y acompañamientos) dentro del tiempo límite. <span class="confirmar">Por confirmar</span></li>
      <li>No se permite levantarse de la mesa ni recibir ayuda de otras personas, salvo en los retos de pareja o grupales según sus reglas.</li>
      <li>Se puede pedir bebida durante el reto. <span class="confirmar">Por confirmar</span></li>
      <li>No se permite usar utensilios ni recipientes propios. <span class="confirmar">Por confirmar</span></li>
    </ul>

    <h2 id="descalificacion"><i class="ti ti-ban"></i>5. Descalificación</h2>
    <p>El participante queda descalificado, sin devolución, si:</p>
    <ul>
      <li>No termina el plato dentro del tiempo límite.</li>
      <li>Vomita durante el reto o en los <strong>5 minutos</strong> siguientes. <span class="confirmar">Por confirmar</span></li>
      <li>Esconde, tira o deja caer comida de forma intencional.</li>
      <li>Recibe ayuda no permitida.</li>
    </ul>

    <h2 id="especificas"><i class="ti ti-flame"></i>6. Reglas por reto</h2>
    @foreach ($retos as $reto)
      <p><strong>{{ $reto->nombre }}</strong> ({{ mb_strtolower(\App\Models\Reto::MODALIDADES[$reto->modalidad] ?? $reto->modalidad) }}, {{ $reto->participantes }} participante(s), tiempo: {{ $reto->tiempo }})</p>
      @if ($reto->reglas)
        <ul>
          @foreach (preg_split('/\r?\n/', trim($reto->reglas)) as $regla)
            @if (trim($regla) !== '')<li>{{ $regla }}</li>@endif
          @endforeach
        </ul>
      @endif
    @endforeach

    <h2 id="premio"><i class="ti ti-trophy"></i>7. Entrega del premio</h2>
    <ul>
      <li>El premio se entrega el mismo día, en efectivo o por transferencia/Yape, tras verificar el resultado. <span class="confirmar">Por confirmar</span></li>
      <li>En los retos de pareja o grupales, el premio es uno solo para todo el equipo.</li>
      <li>El ganador debe presentar su DNI para recibir el premio.</li>
    </ul>

    <h2 id="salud"><i class="ti ti-heartbeat"></i>8. Salud y responsabilidad</h2>
    <ul>
      <li>Los retos implican comer grandes cantidades de comida, y en el caso de las alitas, comida <strong>muy picante</strong>.</li>
      <li>No se recomienda participar a personas con enfermedades gástricas, cardiacas, diabetes, alergias alimentarias o embarazo.</li>
      <li>El participante declara estar en buenas condiciones de salud y participar bajo su propia responsabilidad.</li>
      <li>El participante debe avisar antes del reto si tiene alguna alergia o restricción alimentaria.</li>
    </ul>

    <h2 id="imagen"><i class="ti ti-camera"></i>9. Uso de imagen</h2>
    <p>El restaurante puede fotografiar o grabar el reto y publicar el contenido en sus redes sociales y en el Salón de la Fama de la web. Si no deseas aparecer, avísalo antes de empezar. <span class="confirmar">Por confirmar</span></p>

    <p class="updated">Última actualización: diciembre de 2026.</p>
  </article>
</div>
@endsection
