{{-- Pago del 50% restante desde la web (página de la reserva del cliente) --}}
@if ($reserva->saldo_por_verificar)
    <div class="saldo-box saldo-espera" role="status">
        <span class="saldo-pulso" aria-hidden="true"></span>
        <div>
            <b>Comprobante del saldo recibido</b>
            <p>{{ soles($reserva->saldo) }} por {{ $reserva->saldo_metodo_texto }} · enviado a las {{ $reserva->saldo_reportado_at->format('g:i A') }}.
                Muéstrale esta pantalla al personal: en cuanto verifiquen tu pago aparecerá <b>«Listo para el reto»</b>.</p>
        </div>
    </div>
@elseif ($reserva->estado === 'confirmada')
    <div class="saldo-box" id="pagar-saldo">
        <h2><i class="ti ti-cash"></i> Paga tu saldo aquí</h2>

        @if ($reserva->saldo_rechazo)
            <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div><b>No pudimos verificar tu comprobante anterior.</b> {{ $reserva->saldo_rechazo }} Vuelve a enviarlo o paga en caja.</div></div>
        @endif
        @error('saldo')
            <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>{{ $message }}</div></div>
        @enderror

        @if ($reserva->puede_pagar_saldo)
            <p class="saldo-intro">Ya en el local, yapea o plinea el <b>50% restante</b> y sube la captura. El personal lo verificará en el momento.</p>

            <div class="saldo-monto"><small>Monto a pagar</small><b>{{ soles($reserva->saldo) }}</b></div>

            <div class="rr-metodo saldo-datos">
                <img src="{{ asset('img/yape.jpg') }}" alt="Yape" class="logo-pago yape" width="44" height="44"><img src="{{ asset('img/plin.jpg') }}" alt="Plin" class="logo-pago plin" width="44" height="44">
                <div class="banco-datos">
                    <div><small>Número</small><b>{{ $ajustes['whatsapp'] }}</b><button type="button" class="copiar" data-copiar="{{ $ajustes['whatsapp'] }}" aria-label="Copiar número"><i class="ti ti-copy"></i></button></div>
                    @if ($ajustes['yape_titular'])<div><small>A nombre de</small><b>{{ $ajustes['yape_titular'] }}</b></div>@endif
                </div>
            </div>
            @isset($metodosSaldo['transferencia'])
                <div class="rr-metodo saldo-datos">
                    <span class="pill transf"><i class="ti ti-building-bank"></i> {{ $ajustes['banco_nombre'] }}</span>
                    <div class="banco-datos">
                        <div><small>N.° de cuenta</small><b>{{ $ajustes['banco_cuenta'] }}</b><button type="button" class="copiar" data-copiar="{{ $ajustes['banco_cuenta'] }}" aria-label="Copiar cuenta"><i class="ti ti-copy"></i></button></div>
                        @if ($ajustes['banco_titular'])<div><small>Titular</small><b>{{ $ajustes['banco_titular'] }}</b></div>@endif
                    </div>
                </div>
            @endisset

            <form method="POST" action="{{ route('reservas.saldo', $reserva->token) }}" enctype="multipart/form-data" id="form-saldo" class="saldo-form">
                @csrf
                <label class="saldo-label">¿Cómo pagaste?</label>
                <div class="metodos">
                    @foreach ($metodosSaldo as $clave => $texto)
                        <label><input type="radio" name="saldo_metodo" value="{{ $clave }}" @checked(old('saldo_metodo', 'yape') === $clave)>
                            <i class="ti ti-{{ $clave === 'transferencia' ? 'building-bank' : 'device-mobile' }}"></i> {{ $texto }}</label>
                    @endforeach
                </div>
                @error('saldo_metodo')<span class="field-error">{{ $message }}</span>@enderror

                <label @class(['upload', 'is-invalid' => $errors->has('saldo_comprobante')]) data-upload>
                    <input type="file" name="saldo_comprobante" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                    <span class="upload-vacio">
                        <i class="ti ti-camera"></i>
                        <span>Sube la captura de tu pago o <b>toma una foto</b></span>
                        <small>JPG, PNG o PDF · máximo 5 MB</small>
                    </span>
                    <span class="upload-lleno" hidden>
                        <img alt="" data-upload-img>
                        <i class="ti ti-file-type-pdf" data-upload-pdf hidden></i>
                        <span><b data-upload-nombre></b><small>Toca para cambiar el archivo</small></span>
                    </span>
                </label>
                @error('saldo_comprobante')<span class="field-error">{{ $message }}</span>@enderror

                <button type="submit" class="btn btn-primary btn-lg btn-block"><i class="ti ti-send"></i> Enviar pago de {{ soles($reserva->saldo) }}</button>
                <p class="form-seguro"><i class="ti ti-lock"></i> Tu comprobante solo lo ve el restaurante. También puedes pagar en caja (efectivo o tarjeta).</p>
            </form>
        @else
            <p class="saldo-intro"><i class="ti ti-calendar"></i> El <b>{{ $reserva->fecha->translatedFormat('l j \d\e F') }}</b>, al llegar al local, podrás pagar aquí el saldo de <b>{{ soles($reserva->saldo) }}</b> con Yape o Plin. También puedes pagar en caja.</p>
        @endif
    </div>
@endif
