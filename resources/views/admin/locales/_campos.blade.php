<div><label>Nombre del local *</label>
    <input name="nombre" value="{{ $val($form, 'nombre', $local?->nombre) }}" maxlength="60" placeholder="Ej. Local Centro" required class="{{ $err($form, 'nombre') ? 'is-invalid' : '' }}">
    <span class="field-error">{{ $err($form, 'nombre') }}</span>
</div>
<div><label>Orden</label>
    <input type="number" name="orden" min="0" value="{{ $val($form, 'orden', $local?->orden) }}" placeholder="Automático">
</div>
<div class="full"><label>Dirección *</label>
    <input name="direccion" value="{{ $val($form, 'direccion', $local?->direccion) }}" maxlength="200" placeholder="Ej. Av. Principal 123, Cerro Colorado" required class="{{ $err($form, 'direccion') ? 'is-invalid' : '' }}">
    <span class="field-error">{{ $err($form, 'direccion') }}</span>
</div>
<div class="full"><label>Horario de atención</label>
    <input name="horario" value="{{ $val($form, 'horario', $local?->horario) }}" maxlength="150" placeholder="Ej. Lunes a domingo, 12:00 PM – 11:00 PM">
</div>
<div class="full"><label>Enlace "Cómo llegar" (Google Maps)</label>
    <input name="maps_url" value="{{ $val($form, 'maps_url', $local?->maps_url) }}" placeholder="https://maps.app.goo.gl/..." class="{{ $err($form, 'maps_url') ? 'is-invalid' : '' }}">
    <span class="field-error">{{ $err($form, 'maps_url') }}</span>
</div>
<div class="full"><label>Mapa insertado (enlace "src" de Google Maps)</label>
    <input name="maps_embed" value="{{ $val($form, 'maps_embed', $local?->maps_embed) }}" placeholder="https://www.google.com/maps/embed?pb=..." class="{{ $err($form, 'maps_embed') ? 'is-invalid' : '' }}">
    <span class="field-error">{{ $err($form, 'maps_embed') }}</span>
    <small style="color:var(--muted)">En Google Maps: Compartir → Insertar un mapa → copia solo el texto entre comillas de src="…".</small>
</div>
