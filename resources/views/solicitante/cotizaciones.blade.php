
@extends('layouts.app')

@section('titulo', 'Autorizar cotizaciones')

@section('contenido')

<div class="flex items-center justify-between mb-6 gap-4">
    <div>
        <h1 class="text-xl font-semibold">Autorizar cotizaciones</h1>
        <p class="text-xs text-stamp-neutral mt-1">
            Revisa y autoriza las cotizaciones enviadas por Compras.
        </p>
    </div>

    <a href="{{ route('solicitante.index') }}"
       class="border border-line text-sm px-4 py-2 rounded-sm hover:bg-gray-50 transition-colors">
        Regresar
    </a>
</div>

{{-- Mensajes --}}
@if (session('exito'))
    <div class="bg-green-50 border border-green-200 text-green-700 p-3 rounded-sm text-sm mb-4">
        {{ session('exito') }}
    </div>
@endif

@if (session('error'))
    <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-sm text-sm mb-4">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-sm text-sm mb-4">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@if ($ordenes->isEmpty())

    <div class="bg-white border border-line rounded-sm p-10 text-center">
        <div class="text-sm font-medium text-stamp-neutral">
            No tienes cotizaciones pendientes de autorización.
        </div>
        <p class="text-xs text-stamp-neutral mt-2">
            Cuando Compras envíe una cotización, aparecerá aquí.
        </p>
    </div>

@else

    <div class="bg-white border border-line rounded-sm divide-y divide-line">

        @foreach ($ordenes as $orden)

            @php
                $cotizacion = $orden->cotizacion;
                $requisicion = $orden->requisicion;
                $proveedor = $cotizacion->proveedor ?? null;
            @endphp

            <div class="p-5">

                {{-- Encabezado --}}
                <div class="flex items-start justify-between gap-4 flex-wrap mb-4">

                    <div>
                        <div class="font-semibold text-base">
                            {{ $orden->folio }}
                        </div>

                        <div class="text-xs text-stamp-neutral mt-1 font-mono">
                            Enviada el {{ $orden->created_at?->format('d/m/Y H:i') }}
                        </div>
                    </div>

                    <x-status-badge estatus="{{ $orden->estatus }}" />

                </div>

                {{-- Información --}}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">

                    <div>
                        <div class="text-xs text-stamp-neutral mb-1">
                            Requisición
                        </div>
                        <div class="text-sm font-medium">
                            {{ $requisicion->folio ?? 'ID '.$requisicion->id }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-stamp-neutral mb-1">
                            Proveedor
                        </div>
                        <div class="text-sm font-medium">
                            {{ $proveedor->nombre ?? $proveedor->razon_social ?? 'No disponible' }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-stamp-neutral mb-1">
                            Descripción
                        </div>
                        <div class="text-sm font-medium">
                            {{ $requisicion->titulo ?? $requisicion->descripcion ?? 'Sin descripción' }}
                        </div>
                    </div>

                    <div>
                        <div class="text-xs text-stamp-neutral mb-1">
                            Total cotizado
                        </div>
                        <div class="text-lg font-semibold text-ledger">
                            ${{ number_format($cotizacion->monto ?? 0, 2) }}
                        </div>
                    </div>
                     <div>
                        <div class="text-xs text-stamp-neutral mb-1">
                            Cotización
                        </div>
                        <div class="text-lg font-semibold text-ledger">
                             @if (!empty($cotizacion->pdf_path))
                                        <a href="{{ asset('storage/' . $cotizacion->pdf_path) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 text-sm font-medium text-ledger hover:underline">
                                            <span>Ver PDF de cotización</span>
                                            <span>↗</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-stamp-neutral">
                                            No hay PDF adjunto
                                        </span>
                                    @endif
                        </div>
                    </div>

                </div>

                {{-- Acciones --}}
                <div class="flex justify-end items-center gap-3 flex-wrap border-t border-line pt-4">

                    <form action="{{ route('solicitante.cotizaciones.autorizar', $orden) }}"
                          method="POST"
                          onsubmit="return confirm('¿Confirmas que deseas autorizar esta cotización?');">
                        @csrf

                        <button type="submit"
                                class="bg-ledger text-white text-sm font-medium px-4 py-2 rounded-sm hover:bg-ledger-dark transition-colors">
                            Autorizar cotización
                        </button>
                    </form>

                    <details class="relative">
                        <summary class="list-none cursor-pointer border border-red-200 text-red-700 text-sm font-medium px-4 py-2 rounded-sm hover:bg-red-50">
                            Rechazar
                        </summary>

                        <div class="mt-3 w-full md:w-96 md:absolute md:right-0 md:z-10 bg-white border border-line rounded-sm shadow-lg p-4">

                            <form action="{{ route('solicitante.cotizaciones.rechazar', $orden) }}"
                                  method="POST">
                                @csrf

                                <label class="block text-sm font-medium mb-2">
                                    Motivo del rechazo
                                </label>

                                <textarea name="motivo"
                                          rows="3"
                                          maxlength="1000"
                                          required
                                          placeholder="Explica por qué rechazas esta cotización..."
                                          class="w-full border border-line rounded-sm p-3 text-sm focus:outline-none focus:border-ledger"></textarea>

                                <div class="flex justify-end mt-3">
                                    <button type="submit"
                                            class="bg-red-600 text-white text-sm font-medium px-4 py-2 rounded-sm hover:bg-red-700 transition-colors">
                                        Confirmar rechazo
                                    </button>
                                </div>
                            </form>

                        </div>
                    </details>

                </div>

            </div>

        @endforeach

    </div>

    <div class="mt-4">
        {{ $ordenes->links() }}
    </div>

@endif

@endsection
