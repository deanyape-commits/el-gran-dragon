<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Support\Respaldo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ConfiguracionController extends Controller
{
    public function edit()
    {
        return view('admin.configuracion', ['respaldos' => Respaldo::lista()]);
    }

    /** Crea una copia de seguridad en el momento. */
    public function crearRespaldo()
    {
        try {
            Respaldo::crear();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo crear la copia de seguridad: '.$e->getMessage());
        }

        return back()->with('ok', 'Copia de seguridad creada. Descárgala y guárdala en Google Drive o en tu computadora.');
    }

    public function descargarRespaldo(string $nombre)
    {
        $ruta = Respaldo::ruta($nombre);
        abort_unless($ruta, 404);

        return response()->download($ruta);
    }

    public function update(Request $request)
    {
        $datos = $request->validate([
            'razon_social' => ['nullable', 'string', 'max:150'],
            'ruc' => ['nullable', 'digits:11'],
            'email' => ['nullable', 'email', 'max:120'],
            'whatsapp' => ['required', 'regex:/^9\d{8}$/'],
            'yape_titular' => ['nullable', 'string', 'max:100'],
            'banco_nombre' => ['nullable', 'string', 'max:60', 'required_with:banco_cuenta'],
            'banco_titular' => ['nullable', 'string', 'max:120', 'required_with:banco_cuenta'],
            'banco_cuenta' => ['nullable', 'string', 'max:30', 'regex:/^[\d\- ]+$/'],
            'banco_cci' => ['nullable', 'regex:/^\d{20}$/'],
            'hora_inicio_retos' => ['required', 'integer', 'between:0,23'],
            'hora_fin_retos' => ['required', 'integer', 'between:1,24', 'gt:hora_inicio_retos'],
            'anticipacion_dias' => ['required', 'integer', 'between:0,30'],
            'cupos_por_hora' => ['required', 'integer', 'between:1,20'],
        ], [
            'ruc.digits' => 'El RUC debe tener 11 dígitos.',
            'banco_cci.regex' => 'El CCI debe tener 20 dígitos, sin espacios ni guiones.',
            'banco_cuenta.regex' => 'El número de cuenta solo puede tener números y guiones.',
            'banco_nombre.required_with' => 'Indica el banco de la cuenta.',
            'banco_titular.required_with' => 'Indica el titular de la cuenta.',
            'whatsapp.regex' => 'El WhatsApp debe tener 9 dígitos y empezar con 9.',
            'hora_fin_retos.gt' => 'La hora de fin debe ser mayor que la de inicio.',
        ]);

        Ajuste::guardar(array_map(fn ($v) => $v ?? '', $datos));

        return back()->with('ok', 'Configuración guardada.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'password_actual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['password_actual' => 'la contraseña actual', 'password' => 'la nueva contraseña']);

        $request->user()->update(['password' => $request->password]);

        return back()->with('ok', 'Contraseña actualizada.');
    }
}
