@extends('layouts.publico')

@section('titulo', 'Política de privacidad — El Gran Dragón')

@section('contenido')
<header class="legal-hero">
  <div class="container">
    <div class="crumbs"><a href="{{ route('home') }}">Inicio</a><i class="ti ti-chevron-right"></i><span>Política de privacidad</span></div>
    <h1>Política de privacidad</h1>
    <p>Cómo tratamos los datos personales que nos das al reservar un reto, presentar un reclamo o contactarnos, conforme a la Ley N.° 29733, Ley de Protección de Datos Personales, y su Reglamento.</p>
  </div>
</header>

<div class="container legal-layout">
  <aside class="toc">
    <b>Contenido</b>
    <a href="#responsable">1. Responsable</a>
    <a href="#datos">2. Datos que recopilamos</a>
    <a href="#finalidad">3. Para qué los usamos</a>
    <a href="#conservacion">4. Tiempo de conservación</a>
    <a href="#terceros">5. Compartición con terceros</a>
    <a href="#seguridad">6. Seguridad</a>
    <a href="#derechos">7. Tus derechos (ARCO)</a>
    <a href="#cookies">8. Cookies</a>
    <a href="#cambios">9. Cambios a esta política</a>
  </aside>

  <article class="prose">
    <div class="callout draft"><i class="ti ti-alert-triangle"></i><div><strong>Borrador para revisión.</strong> Hay que completar los datos marcados como pendientes. Se recomienda que un abogado lo revise antes de publicarlo.</div></div>

    <h2 id="responsable"><i class="ti ti-building-store"></i>1. Responsable del tratamiento</h2>
    <table>
      <tbody>
        <tr><th>Razón social</th><td>{{ $ajustes['razon_social'] ?: '[Pendiente]' }}</td></tr>
        <tr><th>RUC</th><td>{{ $ajustes['ruc'] ?: '[Pendiente]' }}</td></tr>
        <tr><th>Domicilio</th><td>{{ $ajustes['direccion'] ?: '[Pendiente]' }}</td></tr>
        <tr><th>Contacto</th><td>WhatsApp {{ implode(' ', str_split($ajustes['whatsapp'], 3)) }}{{ $ajustes['email'] ? ' · '.$ajustes['email'] : '' }}</td></tr>
      </tbody>
    </table>

    <h2 id="datos"><i class="ti ti-database"></i>2. Datos que recopilamos</h2>
    <ul>
      <li><strong>Reserva de retos:</strong> nombres, apellidos, celular, DNI (opcional), reto, fecha y hora, y la imagen del comprobante de pago.</li>
      <li><strong>Libro de Reclamaciones:</strong> nombre, documento de identidad, domicilio, teléfono, correo y el detalle del reclamo o queja.</li>
      <li><strong>Resultados de retos:</strong> nombre y tiempo logrado, solo para uso interno del restaurante (en la web el Salón de la Fama no publica nombres) y, si lo autorizas, fotos o videos.</li>
    </ul>
    <p>No recopilamos datos bancarios. Los pagos se hacen directamente en Yape o Plin, fuera de esta web.</p>

    <h2 id="finalidad"><i class="ti ti-target"></i>3. Para qué usamos tus datos</h2>
    <ul>
      <li>Registrar, validar y confirmar tu reserva.</li>
      <li>Contactarte por WhatsApp o llamada sobre tu reserva.</li>
      <li>Entregar el premio y verificar la identidad del ganador.</li>
      <li>Atender tus reclamos y quejas en los plazos de ley.</li>
      <li>Publicar resultados en la web y redes sociales, solo si lo autorizas.</li>
    </ul>

    <h2 id="conservacion"><i class="ti ti-clock"></i>4. Tiempo de conservación</h2>
    <p>Conservamos los datos de reservas durante <strong>12 meses</strong> <span class="confirmar">Por confirmar</span> después del reto, y los de reclamos durante el tiempo que exige la normativa de protección al consumidor. Después se eliminan o anonimizan.</p>

    <h2 id="terceros"><i class="ti ti-share"></i>5. Compartición con terceros</h2>
    <p>No vendemos ni cedemos tus datos. Solo los compartimos con proveedores necesarios para operar la web (por ejemplo, el servicio de hosting) y con las autoridades cuando la ley lo exija.</p>

    <h2 id="seguridad"><i class="ti ti-shield-lock"></i>6. Seguridad</h2>
    <p>Aplicamos medidas técnicas y organizativas para proteger tus datos: conexión cifrada (HTTPS), acceso al panel restringido con contraseña y almacenamiento privado de los comprobantes, que no son visibles públicamente.</p>

    <h2 id="derechos"><i class="ti ti-user-check"></i>7. Tus derechos (ARCO)</h2>
    <p>Puedes ejercer tus derechos de <strong>Acceso, Rectificación, Cancelación y Oposición</strong> escribiendo {{ $ajustes['email'] ? 'a '.$ajustes['email'].' o ' : '' }}al WhatsApp {{ implode(' ', str_split($ajustes['whatsapp'], 3)) }}, con una copia de tu documento de identidad. Responderemos en los plazos que establece la ley.</p>
    <p>Si consideras que no atendimos tu solicitud, puedes presentar una reclamación ante la Autoridad Nacional de Protección de Datos Personales del Ministerio de Justicia y Derechos Humanos.</p>

    <h2 id="cookies"><i class="ti ti-cookie"></i>8. Cookies</h2>
    <p>Esta web usa solo cookies técnicas, necesarias para su funcionamiento (por ejemplo, para mantener la sesión del formulario). No usamos cookies de publicidad. <span class="confirmar">Por confirmar</span></p>

    <h2 id="cambios"><i class="ti ti-refresh"></i>9. Cambios a esta política</h2>
    <p>Si modificamos esta política, publicaremos la nueva versión en esta página con su fecha de actualización.</p>

    <p class="updated">Última actualización: diciembre de 2026.</p>
  </article>
</div>
@endsection
