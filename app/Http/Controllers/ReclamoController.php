<?php

namespace App\Http\Controllers;

use App\Mail\ReclamoRegistrado;
use App\Models\Reclamo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReclamoController extends Controller
{
    public function create()
    {
        $anio = now()->year;
        $ultimo = Reclamo::where('numero', 'like', "$anio-%")->max('numero');
        $siguiente = $anio.'-'.str_pad((string) ($ultimo ? ((int) substr($ultimo, 5)) + 1 : 1), 6, '0', STR_PAD_LEFT);

        return view('legal.reclamaciones', compact('siguiente'));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'tipo_documento' => ['required', 'in:DNI,Carné de extranjería,Pasaporte'],
            'numero_documento' => ['required', 'string', 'max:20'],
            'domicilio' => ['required', 'string', 'max:200'],
            'telefono' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:120'],
            'es_menor' => ['nullable', 'boolean'],
            'apoderado_nombre' => ['required_if:es_menor,1', 'nullable', 'string', 'max:120'],
            'apoderado_documento' => ['required_if:es_menor,1', 'nullable', 'string', 'max:20'],
            'bien_tipo' => ['required', 'in:servicio,producto'],
            'monto_reclamado' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'bien_descripcion' => ['required', 'string', 'max:200'],
            'tipo' => ['required', 'in:reclamo,queja'],
            'detalle' => ['required', 'string', 'max:3000'],
            'pedido' => ['required', 'string', 'max:2000'],
            'acepta_datos' => ['accepted'],
        ]);

        unset($datos['acepta_datos']);
        $datos['es_menor'] = $request->boolean('es_menor');

        $reclamo = Reclamo::registrar($datos);

        try {
            Mail::to($reclamo->email)->send(new ReclamoRegistrado($reclamo));
            if ($correoNegocio = ajuste('email')) {
                Mail::to($correoNegocio)->send(new ReclamoRegistrado($reclamo, paraNegocio: true));
            }
        } catch (\Throwable $e) {
            Log::error('No se pudo enviar el correo del reclamo '.$reclamo->numero.': '.$e->getMessage());
        }

        return redirect()->route('reclamos.enviado')->with('reclamo_numero', $reclamo->numero)->with('reclamo_email', $reclamo->email);
    }

    public function enviado()
    {
        if (! session('reclamo_numero')) {
            return redirect()->route('reclamos.create');
        }

        return view('legal.reclamo-enviado');
    }
}
