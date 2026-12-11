<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ReclamoRespondido;
use App\Models\Reclamo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReclamoController extends Controller
{
    public function index(Request $request)
    {
        $reclamos = Reclamo::query()
            ->when($request->estado === 'pendientes', fn ($q) => $q->whereNull('respondido_at'))
            ->when($request->estado === 'respondidos', fn ($q) => $q->whereNotNull('respondido_at'))
            ->orderByRaw('CASE WHEN respondido_at IS NULL THEN 0 ELSE 1 END')
            ->latest()
            ->paginate(20)->withQueryString();

        $inicioMes = now()->startOfMonth();

        return view('admin.reclamos.index', [
            'reclamos' => $reclamos,
            'pendientes' => Reclamo::whereNull('respondido_at')->get(),
            'respondidosMes' => Reclamo::where('respondido_at', '>=', $inicioMes)->count(),
            'totalReclamos' => Reclamo::where('tipo', 'reclamo')->count(),
            'totalQuejas' => Reclamo::where('tipo', 'queja')->count(),
        ]);
    }

    public function show(Reclamo $reclamo)
    {
        return view('admin.reclamos.show', compact('reclamo'));
    }

    public function responder(Request $request, Reclamo $reclamo)
    {
        abort_if($reclamo->respondido, 422);

        $datos = $request->validate(['respuesta' => ['required', 'string', 'min:10', 'max:5000']]);
        $reclamo->update(['respuesta' => $datos['respuesta'], 'respondido_at' => now()]);

        try {
            Mail::to($reclamo->email)->send(new ReclamoRespondido($reclamo));
            $mensaje = 'Respuesta registrada y enviada a '.$reclamo->email.'.';
        } catch (\Throwable $e) {
            Log::error('No se pudo enviar la respuesta del reclamo '.$reclamo->numero.': '.$e->getMessage());
            $mensaje = 'Respuesta registrada, pero no se pudo enviar el correo. Revisa la configuración de correo.';
        }

        return redirect()->route('admin.reclamos.show', $reclamo)->with('ok', $mensaje);
    }
}
