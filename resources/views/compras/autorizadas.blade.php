@extends('layouts.app')

@section('titulo', 'Autorizadas por facturar')

@section('contenido')
<h1 class="text-xl font-semibold mb-1">Autorizadas por facturar</h1>
<p class="text-sm text-stamp-neutral mb-6">Carga la factura y la fecha de pago para enviar la orden a contabilidad.</p>

@if ($ordenes->isEmpty())
    <div class="bg-white border border-line rounded-sm p-8 text-center text-stamp-neutral text-sm">
        No hay solicitudes pendientes de autorización.
    </div>
@else
    <div class="space-y-3">
        @foreach ($ordenes as $o)
            <div x-data="{ abierto: false }" class="bg-white border border-line rounded-sm p-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="folio-stamp text-xs font-semibold tracking-wider uppercase inline-flex items-center gap-1.5 border px-2 py-1 rounded-sm text-stamp-pending border-stamp-pending">
                            {{ $o->folio }}
                        </span>
                        <div class="font-medium mt-1">{{ $o->requisicion->titulo }}</div>
                        <div class="text-xs text-stamp-neutral mt-0.5">
                            Solicitó {{ $o->requisicion->solicitante->name }} · Proveedor {{ $o->cotizacion->proveedor->nombre }}
                        </div>
                        <div class="text-sm font-mono mt-1">
                            {{ $o->cotizacion->moneda }} ${{ number_format($o->cotizacion->monto, 2) }}
                        </div>
                         @if ($o->requisicion->archivos->isNotEmpty())
                            <a href="{{ asset('storage/' . $o->requisicion->archivos->first()->ruta) }}" target="_blank" class="text-xs text-ledger hover:underline">
                                Ver PDF de requisición
                            </a>
                        @endif
                        @if ($o->cotizacion->pdf_path)
                            <a href="{{ asset('storage/' . $o->cotizacion->pdf_path) }}" target="_blank" class="text-xs text-ledger hover:underline">
                                Ver PDF de cotización
                            </a>
                        @endif
                        @if ($o->pdf_path)
                            <a href="{{ asset('storage/' . $o->pdf_path) }}" target="_blank" class="text-xs text-ledger hover:underline">
                                Ver orden de compra
                            </a>
                        @endif
                    </div>
                    <button @click="abierto = !abierto"
                            class="bg-white border border-line text-ink font-medium px-4 py-2 rounded-sm hover:bg-paper transition-colors text-sm">
                        <span x-text="abierto ? 'Cerrar' : 'Revisar'"></span>
                    </button>
                </div>

              <div x-show="abierto" x-cloak class="mt-5 pt-5 border-t border-line grid md:grid-cols-2 gap-4">
                        @if ($errors->any())
                            <div class="md:col-span-2 text-sm text-red-700">{{ $errors->first() }}</div>
                        @endif

                        @if (! $o->archivos->contains('tipo', 'po'))
                            @if ($o->estatus === 'autorizada')
                                <form method="POST" action="{{ route('compras.ordenes.factura', $o) }}" enctype="multipart/form-data" class="bg-paper border border-line rounded-sm p-4 space-y-3">
                                    @csrf
                                    <div class="text-xs uppercase tracking-wide text-stamp-neutral font-medium">Cargar PO</div>
                                    <input type="file" name="po" accept="application/pdf" required class="w-full border border-line rounded-sm px-3 py-2 bg-white text-sm">
                                    <label class="block text-xs">Fecha de pago programada</label>
                                    <input type="date" name="fecha_pago_programada" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="w-full border border-line rounded-sm px-3 py-2 bg-white">
                                    <button type="submit" class="w-full bg-ledger text-white font-medium px-4 py-2 rounded-sm hover:bg-ledger-dark text-sm">Guardar y enviar PO</button>
                                </form>
                            @endif
                        @else
                            <form method="POST" action="{{ route('compras.ordenes.comprobantes', $o) }}" enctype="multipart/form-data" class="bg-paper border border-line rounded-sm p-4 space-y-3">
                                @csrf
                                <div class="text-xs uppercase tracking-wide text-stamp-neutral font-medium">Factura y evidencia</div>
                                <label class="block text-xs">Facturas (PDF o XML)</label>
                                <input type="file" name="facturas[]" multiple accept=".pdf,.xml" class="w-full border border-line rounded-sm px-3 py-2 bg-white text-sm">
                                <label class="block text-xs">Fotos de evidencia</label>
                                <input type="file" name="evidencias[]" multiple accept="image/jpeg,image/png,image/webp" class="w-full border border-line rounded-sm px-3 py-2 bg-white text-sm">
                                <button type="submit" class="w-full bg-ledger text-white font-medium px-4 py-2 rounded-sm hover:bg-ledger-dark text-sm">Subir archivos</button>
                            </form>

                            <div class="bg-paper border border-line rounded-sm p-4 text-sm space-y-1">
                                <div class="text-xs uppercase tracking-wide text-stamp-neutral font-medium">Archivos cargados</div>
                                @foreach ($o->archivos as $a)
                                    <div>
                                        {{ ucfirst($a->tipo) }}: {{ $a->nombre_original }}
                                        <a href="{{ asset('storage/'.$a->path) }}" target="_blank" class="underline">Ver</a>
                                        <a href="{{ asset('storage/'.$a->path) }}" download="{{ $a->nombre_original }}" class="underline ml-2">Descargar</a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4">{{ $ordenes->links() }}</div>
@endif
@endsection
