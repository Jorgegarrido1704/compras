<?php

namespace App\Http\Controllers;

use App\Mail\OrdenCompraPO;
use App\Models\Cotizacion;
use App\Models\OrdenCompra;
use App\Models\Proveedor;
use App\Models\Requisicion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ComprasController extends Controller
{
    public function index(Request $request)
    {
        $query = Requisicion::with('solicitante')->latest();

        $estatus = $request->query('estatus', 'solicitada');
        if ($estatus !== '') {
            $query->where('estatus', $estatus);
        }

        $requisiciones = $query->paginate(15)->withQueryString();

        return view('compras.index', compact('requisiciones'));
    }

    public function autorizadas(Request $request)
    {
        $ordenes = OrdenCompra::with(['cotizacion.proveedor', 'requisicion.solicitante', 'archivos'])
            ->where(function ($q) {
                $q->where('estatus', 'autorizada')
                    ->orWhereHas('archivos', fn ($a) => $a->where('tipo', 'po'));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('compras.autorizadas', compact('ordenes'));
    }

    public function show(Requisicion $requisicion)
    {
        $requisicion->load(['solicitante', 'archivos', 'cotizaciones.proveedor', 'cotizaciones.ordenCompra']);
        $proveedores = Proveedor::orderBy('nombre')->get();

        return view('compras.show', compact('requisicion', 'proveedores'));
    }

    public function storeCotizacion(Request $request, Requisicion $requisicion)
    {
        $data = $request->validate([
            'proveedor_id' => ['required', 'exists:proveedores,id'],
            'monto' => ['required', 'numeric', 'min:0'],
            'moneda' => ['required', 'in:MXN,USD'],
            'notas' => ['nullable', 'string'],
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $rutaPdf = $request->file('pdf')->store('cotizaciones/'.$requisicion->id, 'public');

        Cotizacion::create([
            'requisicion_id' => $requisicion->id,
            'proveedor_id' => $data['proveedor_id'],
            'creado_por' => $request->user()->id,
            'monto' => $data['monto'],
            'moneda' => $data['moneda'],
            'pdf_path' => $rutaPdf,
            'notas' => $data['notas'] ?? null,
        ]);

        if ($requisicion->estatus === 'solicitada') {
            $requisicion->cambiarEstatus('en_cotizacion', $request->user()->id, 'Primera cotización capturada');
        }

        return back()->with('exito', 'Cotización guardada.');
    }

    public function enviarAutorizacion(Request $request, Cotizacion $cotizacion)
    {
        if ($cotizacion->ordenCompra) {
            return back()->with('error', 'Esta cotización ya fue enviada a autorización.');
        }

        DB::transaction(function () use ($cotizacion, $request) {
            $cotizacion->update(['seleccionada' => true]);

            $orden = OrdenCompra::create([
                'cotizacion_id' => $cotizacion->id,
                'folio' => OrdenCompra::generarFolio(),
                'estatus' => 'pendiente_solicitante',
            ]);

            $orden->historial()->create([
                'estatus_anterior' => null,
                'estatus_nuevo' => 'pendiente_solicitante',
                'user_id' => $request->user()->id,
                'comentario' => 'Enviada a autorización del solicitante',
            ]);

            $cotizacion->requisicion->cambiarEstatus(
                'pendiente_solicitante',
                $request->user()->id,
                'Cotización enviada al solicitante para su autorización'
            );
        });

        return back()->with(
            'exito',
            'Cotización enviada al solicitante para su autorización.'
        );
    }

    /*public function subirFactura(Request $request, OrdenCompra $ordenCompra)
    {
        abort_unless($ordenCompra->estatus === 'autorizada', 422);

        $data = $request->validate([
            'fecha_pago_programada' => ['required', 'date', 'after_or_equal:today'],
            'factura' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $rutaFactura = $request->file('factura')->store(
            'facturas/'.$ordenCompra->folio,
            'public'
        );

        DB::transaction(function () use ($ordenCompra, $data, $rutaFactura, $request) {
            $ordenCompra->update([
                'factura_path' => $rutaFactura,
                'fecha_pago_programada' => $data['fecha_pago_programada'],
            ]);

            $ordenCompra->cambiarEstatus(
                'pendiente_pago',
                $request->user()->id,
                'Factura cargada por compras'
            );

            $ordenCompra->requisicion->cambiarEstatus(
                'pendiente_pago',
                $request->user()->id,
                'Factura cargada, en espera de pago'
            );
        });

        return back()->with('exito', "Factura de {$ordenCompra->folio} guardada.");
    }*/

    public function subirPO(Request $request, OrdenCompra $ordenCompra)
    {
        if ($ordenCompra->estatus !== 'autorizada') {
            return back()->with('exito', "La PO de {$ordenCompra->folio} ya fue cargada.");
        }

        $data = $request->validate([
            'fecha_pago_programada' => ['required', 'date', 'after_or_equal:today'],
            'po' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $archivo = $request->file('po');
        $path = $archivo->store('po/'.$ordenCompra->folio, 'public');
        $nombre = $archivo->getClientOriginalName();

        DB::transaction(function () use ($ordenCompra, $data, $path, $nombre, $request) {
            $ordenCompra->archivos()->create([
                'tipo' => 'po',
                'path' => $path,
                'nombre_original' => $nombre,
                'subido_por' => $request->user()->id,
            ]);

            $ordenCompra->update(['fecha_pago_programada' => $data['fecha_pago_programada']]);

            $ordenCompra->cambiarEstatus('pendiente_pago', $request->user()->id, 'PO cargada por compras');
            $ordenCompra->requisicion->cambiarEstatus('pendiente_pago', $request->user()->id, 'PO cargada, en espera de pago');
        });

        // AJUSTA: cómo identificas al encargado de almacén y al solicitante
        $correos = collect([
            config('compras.almacen_email'),
            $ordenCompra->requisicion->solicitante?->email,
        ])
            ->filter()->unique()->values()->all();

        if (empty($correos)) {
            return back()->with('exito', 'PO guardada, pero no se encontraron destinatarios.');
        }

        try {
            Mail::to($correos)->send(new OrdenCompraPO($ordenCompra, $path, $nombre));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('exito', 'PO guardada, pero el correo NO se pudo enviar.');
        }

        return back()->with('exito', "PO de {$ordenCompra->folio} guardada y enviada.");
    }

    public function subirComprobantes(Request $request, OrdenCompra $ordenCompra)
    {
        abort_unless($ordenCompra->archivos()->where('tipo', 'po')->exists(), 422);

        $request->validate([
            'facturas' => ['required_without:evidencias', 'array'],
            'facturas.*' => ['file', 'mimes:pdf,xml', 'max:10240'],
            'evidencias' => ['required_without:facturas', 'array'],
            'evidencias.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        foreach (['facturas' => 'factura', 'evidencias' => 'evidencia'] as $campo => $tipo) {
            foreach ($request->file($campo, []) as $archivo) {
                $ordenCompra->archivos()->create([
                    'tipo' => $tipo,
                    'path' => $archivo->store("{$campo}/{$ordenCompra->folio}", 'public'),
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'subido_por' => $request->user()->id,
                ]);
            }
        }

        return back()->with('exito', "Archivos de {$ordenCompra->folio} guardados.");
    }

    public function rechazadas()
    {
        $requisiciones = Requisicion::with([
            'solicitante',
            'cotizaciones.proveedor',
            'cotizaciones.ordenCompra',
        ])
            ->where('estatus', 'rechazada_solicitante')
            ->latest()
            ->paginate(15);

        return view('compras.rechazadas', compact('requisiciones'));
    }

    public function reabrirRequisicion(Request $request, Requisicion $requisicion)
    {
        DB::transaction(function () use ($request, $requisicion) {

            $requisicion = Requisicion::whereKey($requisicion->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $requisicion->estatus === 'rechazada_solicitante',
                409,
                'Esta requisición no está rechazada por el solicitante.'
            );

            $requisicion->cambiarEstatus(
                'en_cotizacion',
                $request->user()->id,
                'Requisición reabierta por Compras para revisar o generar una nueva cotización.'
            );
        });

        return redirect()
            ->route('compras.show', $requisicion)
            ->with('exito', 'Requisición reabierta. Ya puedes capturar una nueva cotización.');
    }
}
