
@extends('layouts.app')

@section('content')

<div class="min-h-screen bg-slate-100 px-4 py-6 lg:px-6">

    {{-- ENCABEZADO --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                Almacén Exterior
            </h1>
            <p class="text-sm text-slate-500">
                Administración de ubicaciones y existencias
            </p>
        </div>
        @if(session('success'))
    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

        <a href="{{ route('warehouse.index') }}"
           class="rounded-lg border bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Volver al almacén principal
        </a>
        <button
            type="button"
            onclick="abrirModalUbicacion()"
            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            + Nueva ubicación
        </button>
    </div>

    {{-- INDICADORES --}}
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">

        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Ubicaciones</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">
                {{ $resumen['ubicaciones'] }}
            </p>
        </div>

        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Ocupadas</p>
            <p class="mt-2 text-2xl font-bold text-blue-600">
                {{ $resumen['ocupadas'] }}
            </p>
        </div>

        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Libres</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">
                {{ $resumen['libres'] }}
            </p>
        </div>

        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Alertas</p>
            <p class="mt-2 text-2xl font-bold text-red-600">
                {{ $resumen['alertas'] }}
            </p>
        </div>

    </div>

    {{-- CONTENIDO --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">

        {{-- PLANO --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-800">Plano de ubicaciones</h2>
                    <p class="text-xs text-slate-500">
                        Selecciona un espacio para consultar su contenido.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 text-xs">
                    <span class="flex items-center gap-1">
                        <span class="h-3 w-3 rounded bg-emerald-500"></span>
                        Libre
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="h-3 w-3 rounded bg-blue-500"></span>
                        Ocupado
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="h-3 w-3 rounded bg-red-500"></span>
                        Alerta
                    </span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5">

                <div class="mb-4 flex items-center justify-center rounded-lg border-2 border-dashed border-slate-300 p-3">
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">
                        Acceso al almacén
                    </span>
                </div>

                @forelse($ubicaciones->groupBy('zona') as $zona => $espacios)

                    <div class="mb-5">

                        <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">
                            {{ $zona ?: 'Zona general' }}
                        </h3>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">

                            @foreach($espacios as $ubicacion)

                                @php
                                    $color = match($ubicacion->estado) {
                                        'OCUPADO' => 'border-blue-400 bg-blue-50 text-blue-800',
                                        'ALERTA' => 'border-red-400 bg-red-50 text-red-800',
                                        'INACTIVO' => 'border-slate-300 bg-slate-200 text-slate-500',
                                        default => 'border-emerald-400 bg-emerald-50 text-emerald-800'
                                    };
                                @endphp

                                <button
                                    type="button"
                                    onclick="seleccionarUbicacion({{ $ubicacion->id }})"
                                    class="ubicacion-card min-h-32 rounded-xl border-2 p-3 text-left shadow-sm transition duration-150 hover:-translate-y-0.5 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-indigo-200 {{ $color }}"
                                    data-id="{{ $ubicacion->id }}"
                                    data-codigo="{{ $ubicacion->codigo }}"
                                    data-nombre="{{ $ubicacion->nombre }}"
                                    data-zona="{{ $ubicacion->zona }}"
                                    data-tipo="{{ $ubicacion->tipo }}"
                                    data-estado="{{ $ubicacion->estado }}"
                                    data-total="{{ $ubicacion->total_unidades }}"
                                    data-productos="{{ $ubicacion->productos_distintos }}"
                                >

                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-extrabold">
                                            {{ $ubicacion->codigo }}
                                        </span>

                                        <span class="h-2 w-2 rounded-full bg-current"></span>
                                    </div>

                                    <p class="mt-3 text-xs font-medium">
                                        {{ $ubicacion->nombre }}
                                    </p>

                                    <p class="mt-1 text-[10px] opacity-75">
                                        {{ $ubicacion->productos_distintos }} referencias
                                    </p>

                                    <p class="mt-1 text-xs font-bold">
                                        {{ number_format($ubicacion->total_unidades, 2) }} unidades
                                    </p>

                                </button>

                            @endforeach

                        </div>
                    </div>

                @empty

                    <div class="rounded-xl border-2 border-dashed border-slate-300 p-12 text-center">
                        <p class="font-semibold text-slate-600">
                            Todavía no hay ubicaciones registradas.
                        </p>
                        <p class="mt-2 text-sm text-slate-400">
                            Las ubicaciones aparecerán aquí cuando se creen en el sistema.
                        </p>
                    </div>

                @endforelse

            </div>

        </div>

        {{-- PANEL DE DETALLE --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">

            <h2 class="font-bold text-slate-800">
                Información de ubicación
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Detalle del espacio seleccionado.
            </p>

            <div id="detalle-vacio"
                 class="mt-8 rounded-xl bg-slate-50 p-8 text-center">

                <div class="text-4xl text-slate-300">▦</div>

                <p class="mt-3 text-sm font-medium text-slate-500">
                    Selecciona una ubicación del plano.
                </p>

            </div>

            <div id="detalle-ubicacion" class="mt-5 hidden">

                <div class="rounded-xl bg-slate-900 p-4 text-white">
                    <p class="text-xs text-slate-400">Ubicación seleccionada</p>
                    <h3 id="detalle-codigo" class="mt-1 text-2xl font-bold"></h3>
                    <p id="detalle-nombre" class="mt-1 text-sm text-slate-300"></p>
                </div>

                <div class="mt-4 space-y-3 text-sm">

                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Zona</span>
                        <strong id="detalle-zona"></strong>
                    </div>

                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Tipo</span>
                        <strong id="detalle-tipo"></strong>
                    </div>

                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Estado</span>
                        <strong id="detalle-estado"></strong>
                    </div>

                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Productos distintos</span>
                        <strong id="detalle-productos"></strong>
                    </div>

                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Cantidad total</span>
                        <strong id="detalle-total"></strong>
                    </div>

                </div>

                <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-3">
                    <p class="text-xs text-amber-800">
                        La consulta de productos y lotes se conectará en la siguiente etapa.
                    </p>
                </div>

            </div>

        </div>

    </div>

</div>

<div id="modalUbicacion"
     class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm">

    <div class="my-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">

        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-bold text-slate-800">
                Nueva ubicación
            </h2>

            <button type="button"
                    onclick="cerrarModalUbicacion()"
                    class="text-xl text-slate-400">
                &times;
            </button>
        </div>

        <form method="POST"
              action="{{ route('warehouse.exterior.ubicaciones.store') }}">

            @csrf

            <div class="space-y-4">

                <div>
                    <label class="mb-1 block text-sm font-medium">Código</label>
                    <input id="ubicacionCodigo" name="codigo" required maxlength="50"
                           value="{{ old('codigo') }}"
                           placeholder="Ejemplo: A1"
                           oninput="autocompletarNombreUbicacion()"
                           class="w-full rounded-lg border border-slate-300 p-3 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">Nombre</label>
                    <input id="ubicacionNombre" name="nombre" required maxlength="150"
                           value="{{ old('nombre') }}"
                           placeholder="Se completará con el código"
                           class="w-full rounded-lg border border-slate-300 p-3 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-500">Se propone un nombre automáticamente; puedes modificarlo.</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">Zona</label>
                    <input name="zona" maxlength="100"
                           value="{{ old('zona') }}"
                           placeholder="Ejemplo: Zona A"
                           class="w-full rounded-lg border border-slate-300 p-3 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">Tipo</label>
                    <select name="tipo" required
                            class="w-full rounded-lg border border-slate-300 p-3 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <option value="ESPACIO" @selected(old('tipo', 'PALETA') === 'ESPACIO')>Espacio</option>
                        <option value="PALETA" @selected(old('tipo', 'PALETA') === 'PALETA')>Paleta</option>
                        <option value="AREA" @selected(old('tipo') === 'AREA')>Área</option>
                        <option value="PICKING" @selected(old('tipo') === 'PICKING')>Picking</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Observaciones
                    </label>
                    <textarea name="observaciones" rows="3"
                              class="w-full rounded-lg border border-slate-300 p-3 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">{{ old('observaciones') }}</textarea>
                </div>

            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button"
                        onclick="cerrarModalUbicacion()"
                        class="rounded-lg border px-4 py-2">
                    Cancelar
                </button>

                <button type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                    Guardar ubicación
                </button>
            </div>

        </form>
    </div>
</div>

<script>
function abrirModalUbicacion() {
    const modal = document.getElementById('modalUbicacion');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.getElementById('ubicacionCodigo')?.focus();
}

function cerrarModalUbicacion() {
    const modal = document.getElementById('modalUbicacion');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function autocompletarNombreUbicacion() {
    const codigo = document.getElementById('ubicacionCodigo');
    const nombre = document.getElementById('ubicacionNombre');

    if (!codigo || !nombre) return;

    // Solo propone el nombre si está vacío o si conserva el nombre automático anterior.
    const nombreAnterior = nombre.dataset.auto || '';
    if (nombre.value.trim() === '' || nombre.value === nombreAnterior) {
        nombre.value = codigo.value.trim()
            ? 'Ubicación ' + codigo.value.trim().toUpperCase()
            : '';
        nombre.dataset.auto = nombre.value;
    }
}

// Si Laravel devuelve errores de validación, vuelve a abrir el formulario.
@if($errors->any())
document.addEventListener('DOMContentLoaded', abrirModalUbicacion);
@endif

// Cierra el modal al pulsar fuera del formulario.
document.getElementById('modalUbicacion')?.addEventListener('click', function (event) {
    if (event.target === this) cerrarModalUbicacion();
});
</script>

<script>
function seleccionarUbicacion(id) {

    const tarjeta = document.querySelector(
        '.ubicacion-card[data-id="' + id + '"]'
    );

    if (!tarjeta) return;

    document.querySelectorAll('.ubicacion-card').forEach(card => {
        card.classList.remove('ring-4', 'ring-indigo-400');
    });

    tarjeta.classList.add('ring-4', 'ring-indigo-400');

    document.getElementById('detalle-vacio').classList.add('hidden');
    document.getElementById('detalle-ubicacion').classList.remove('hidden');

    document.getElementById('detalle-codigo').textContent =
        tarjeta.dataset.codigo;

    document.getElementById('detalle-nombre').textContent =
        tarjeta.dataset.nombre;

    document.getElementById('detalle-zona').textContent =
        tarjeta.dataset.zona || 'Sin zona';

    document.getElementById('detalle-tipo').textContent =
        tarjeta.dataset.tipo;

    document.getElementById('detalle-estado').textContent =
        tarjeta.dataset.estado;

    document.getElementById('detalle-productos').textContent =
        tarjeta.dataset.productos;

    document.getElementById('detalle-total').textContent =
        Number(tarjeta.dataset.total).toLocaleString('es-PE');
}
</script>

@endsection
