<?php

namespace App\Http\Controllers;

use App\Models\OrdenCompra;
use App\Models\Requisicion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequisicionController extends Controller
{
    public function index(Request $request)
    {
        $requisiciones = Requisicion::where('solicitante_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return view('solicitante.index', compact('requisiciones'));
    }

    public function nueva()
    {
        return view('solicitante.nueva');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'prioridad' => ['required', 'in:baja,media,alta,urgente'],
            'archivos.*' => ['nullable', 'file', 'max:10240'],
        ]);

        $requisicion = Requisicion::create([
            'solicitante_id' => $request->user()->id,
            'titulo' => $data['titulo'],
            'descripcion' => $data['descripcion'],
            'tipo' => 'compra',
            'prioridad' => $data['prioridad'],
            'estatus' => 'solicitada',
        ]);

        foreach ($request->file('archivos', []) as $archivo) {
            $ruta = $archivo->store('requisiciones/'.$requisicion->id, 'public');

            $requisicion->archivos()->create([
                'nombre_original' => $archivo->getClientOriginalName(),
                'ruta' => $ruta,
                'tipo' => $archivo->getClientMimeType(),
            ]);
        }

        $requisicion->historial()->create([
            'estatus_anterior' => null,
            'estatus_nuevo' => 'solicitada',
            'user_id' => $request->user()->id,
            'comentario' => 'Requisición creada',
        ]);

        return redirect()->route('solicitante.index')->with('exito', 'Requisición enviada correctamente.');
    }

    public function store_servicio(Request $request)
    {
        $data = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'prioridad' => ['required', 'in:baja,media,alta,urgente'],
            'costo_servicio' => ['required', 'numeric', 'min:0'],
            'archivos' => ['required', 'array', 'min:1'],
            'archivos.*' => ['file', 'mimes:pdf', 'max:10240'],
        ]);

        $requisicion = Requisicion::create([
            'solicitante_id' => $request->user()->id,
            'titulo' => $data['titulo'],
            'descripcion' => $data['descripcion'],
            'tipo' => 'servicio',
            'costo_servicio' => $data['costo_servicio'],
            'prioridad' => $data['prioridad'],
            'estatus' => 'pendiente_autorizacion',
        ]);

        foreach ($request->file('archivos', []) as $archivo) {
            $ruta = $archivo->store('requisiciones/'.$requisicion->id, 'public');

            $requisicion->archivos()->create([
                'nombre_original' => $archivo->getClientOriginalName(),
                'ruta' => $ruta,
                'tipo' => $archivo->getClientMimeType(),
            ]);
        }

        $requisicion->historial()->create([
            'estatus_anterior' => null,
            'estatus_nuevo' => 'pendiente_autorizacion',
            'user_id' => $request->user()->id,
            'comentario' => 'Requisición de servicios creada',
        ]);

        return redirect()->route('solicitante.index')->with('exito', 'Requisición de servicios enviada correctamente.');
    }

    public function cotizaciones(Request $request)
    {
        $ordenes = OrdenCompra::with([
            'cotizacion.proveedor',
            'requisicion.solicitante',
            'requisicion.archivos',
            'historial.user',
        ])
            ->whereHas('requisicion', function ($query) use ($request) {
                $query->where('solicitante_id', $request->user()->id);
            })
            ->where('estatus', 'pendiente_solicitante')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('solicitante.cotizaciones', compact('ordenes'));
    }

    public function autorizarCotizacion(
        Request $request,
        OrdenCompra $ordenCompra
    ) {
        DB::transaction(function () use ($request, $ordenCompra) {

            $orden = OrdenCompra::whereKey($ordenCompra->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $orden->requisicion->solicitante_id == $request->user()->id,
                403,
                'No tienes permiso para autorizar esta cotización.'
            );

            abort_unless(
                $orden->estatus === 'pendiente_solicitante',
                409,
                'Esta cotización ya fue procesada.'
            );

            $estatusAnterior = $orden->estatus;

            $orden->update([
                'estatus' => 'pendiente_autorizacion',
            ]);

            $orden->historial()->create([
                'estatus_anterior' => $estatusAnterior,
                'estatus_nuevo' => 'pendiente_autorizacion',
                'user_id' => $request->user()->id,
                'comentario' => 'Cotización autorizada por el solicitante',
            ]);

            $orden->requisicion->cambiarEstatus(
                'pendiente_autorizacion',
                $request->user()->id,
                'Cotización autorizada por el solicitante y enviada a gerencia'
            );
        });

        return back()->with(
            'exito',
            'Cotización autorizada y enviada a gerencia.'
        );
    }

    public function rechazarCotizacion(
        Request $request,
        OrdenCompra $ordenCompra
    ) {
        $request->validate([
            'motivo' => 'required|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $ordenCompra) {

            $orden = OrdenCompra::whereKey($ordenCompra->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $orden->requisicion->solicitante_id == $request->user()->id,
                403,
                'No tienes permiso para rechazar esta cotización.'
            );

            abort_unless(
                $orden->estatus === 'pendiente_solicitante',
                409,
                'Esta cotización ya fue procesada.'
            );

            $estatusAnterior = $orden->estatus;

            $orden->update([
                'estatus' => 'rechazada_solicitante',
            ]);

            $orden->cotizacion->update([
                'seleccionada' => false,
            ]);

            $orden->historial()->create([
                'estatus_anterior' => $estatusAnterior,
                'estatus_nuevo' => 'rechazada_solicitante',
                'user_id' => $request->user()->id,
                'comentario' => $request->motivo,
            ]);

            $orden->requisicion->cambiarEstatus(
                'rechazada_solicitante',
                $request->user()->id,
                $request->motivo
            );
        });

        return back()->with(
            'exito',
            'Cotización rechazada y devuelta a Compras.'
        );
    }
}
