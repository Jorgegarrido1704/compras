
@extends('layouts.app')

@section('titulo', 'Cotizaciones rechazadas')

@section('contenido')

<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-xl font-semibold">Cotizaciones rechazadas</h1>
        <p class="text-sm text-stamp-neutral mt-1">
            Requisiciones devueltas por el solicitante para revisión de Compras.
        </p>
    </div>
    <a href="{{ route('compras.index') }}"
       class="text-sm text-ledger hover:underline">
        Volver a requisiciones
    </a>
</div>

@if ($requisiciones->isEmpty())
    <div class="bg-white border border-line rounded-sm p-8 text-center text-stamp-neutral text-sm">
        No hay requisiciones rechazadas.
    </div>
@else
    <div class="bg-white border border-line rounded-sm divide-y divide-line">
        @foreach ($requisiciones as $r)
            <div class="p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">

                <div class="min-w-0">
                    <div class="font-semibold">
                        {{ $r->titulo ?? $r->descripcion ?? 'Requisición #'.$r->id }}
                    </div>

                    <div class="text-xs text-stamp-neutral mt-1">
                        Requisición #{{ $r->id }}
                        · Solicitante: {{ $r->solicitante->name ?? 'No disponible' }}
                        · {{ $r->updated_at->format('d/m/Y H:i') }}
                    </div>

                    <div class="text-xs text-stamp-neutral mt-2">
                        Cotizaciones registradas: {{ $r->cotizaciones->count() }}
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('compras.show', $r) }}"
                       class="px-3 py-2 border border-line rounded-sm text-sm hover:bg-gray-50">
                        Ver detalle
                    </a>

                    <form method="POST"
                          action="{{ route('compras.reabrir', $r) }}"
                          onsubmit="return confirm('¿Reabrir esta requisición para generar o revisar cotizaciones?')">
                        @csrf

                        <button type="submit"
                                class="bg-ledger text-white px-3 py-2 rounded-sm text-sm hover:bg-ledger-dark">
                            Reabrir cotización
                        </button>
                    </form>
                </div>

            </div>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $requisiciones->links() }}
    </div>
@endif

@endsection
