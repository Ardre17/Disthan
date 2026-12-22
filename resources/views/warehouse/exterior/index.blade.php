@extends('layouts.app')
@section('content')
<div class="min-h-screen bg-slate-100 px-4 py-5 lg:px-6">
    <div class="mx-auto max-w-[1600px]">
        <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-indigo-600">DISTAN · Valle Fértil SAC</p>
                <h1 class="text-2xl font-extrabold text-slate-900">Mapa del Almacén</h1>
                <p class="text-sm text-slate-500">Almacén exterior · Selecciona una ubicación para administrar su mercadería</p>
            </div>
            <a href="{{ route('warehouse.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">← Almacén principal</a>
        </header>

        <div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach([
                ['Total de espacios',$resumen['ubicaciones'],'text-slate-900','bg-indigo-50'],
                ['Ocupados',$resumen['ocupadas'],'text-blue-700','bg-blue-50'],
                ['Libres',$resumen['libres'],'text-emerald-700','bg-emerald-50'],
                ['Alertas',$resumen['alertas'],'text-red-700','bg-red-50']
            ] as $kpi)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">{{ $kpi[0] }}</span>
                    <span class="h-2.5 w-2.5 rounded-full {{ $kpi[3] }}"></span>
                </div>
                <div class="mt-2 text-3xl font-extrabold {{ $kpi[2] }}">{{ $kpi[1] }}</div>
            </div>
            @endforeach
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-1 gap-5 2xl:grid-cols-[minmax(0,1.8fr)_minmax(340px,.8fr)]">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-900">Plano de ubicaciones</h2>
                        <p class="text-xs text-slate-500">Los espacios se generan automáticamente; selecciona uno para asignar o retirar mercadería.</p>
                    </div>
                    <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">PLANO · EXTERIOR</span>
                </div>
                <div class="mb-4 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-3 text-center text-[11px] font-bold uppercase tracking-[.2em] text-slate-400">Acceso al almacén</div>

                <div class="space-y-5 rounded-2xl border border-slate-200 bg-slate-50 p-3 sm:p-4">
                    @foreach($ubicaciones->groupBy('zona') as $zona => $espacios)
                        <div class="rounded-xl border border-slate-200 bg-white p-3 sm:p-4">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-sm font-extrabold text-slate-800">{{ $zona ?: 'Zona general' }}</h3>
                                <span class="text-xs text-slate-400">{{ $espacios->count() }} espacios</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                                @foreach($espacios as $u)
                                    @php
                                        $visual = $u->estado_visual ?? ($u->productos_distintos > 0 ? 'PRODUCTO_TERMINADO' : 'LIBRE');
                                        $style = match($visual) {
                                            'MATERIA_PRIMA' => 'border-emerald-300 bg-emerald-50 text-emerald-900',
                                            'MATERIAL' => 'border-orange-300 bg-orange-50 text-orange-900',
                                            'ENVASE' => 'border-violet-300 bg-violet-50 text-violet-900',
                                            'MIXTO' => 'border-amber-300 bg-amber-50 text-amber-900',
                                            'PRODUCTO_TERMINADO' => 'border-blue-300 bg-blue-50 text-blue-900',
                                            'ALERTA' => 'border-red-300 bg-red-50 text-red-900',
                                            default => 'border-slate-200 bg-white text-slate-600'
                                        };
                                        $dot = match($visual) {
                                            'MATERIA_PRIMA' => 'bg-emerald-500',
                                            'MATERIAL' => 'bg-orange-500',
                                            'ENVASE' => 'bg-violet-500',
                                            'MIXTO' => 'bg-amber-500',
                                            'PRODUCTO_TERMINADO' => 'bg-blue-500',
                                            'ALERTA' => 'bg-red-500',
                                            default => 'bg-slate-300'
                                        };
                                    @endphp
                                    <button type="button"
                                        class="exterior-slot min-h-[88px] rounded-xl border-2 p-2.5 text-left transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-indigo-400 {{ $style }}"
                                        data-id="{{ $u->id }}" data-code="{{ $u->codigo }}" data-name="{{ $u->nombre }}"
                                        data-zone="{{ $u->zona }}" data-type="{{ $u->tipo }}" data-state="{{ $u->estado }}"
                                        data-total="{{ $u->total_unidades }}" data-count="{{ $u->productos_distintos }}"
                                        data-lines='@json($u->existencias)'>
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="text-sm font-extrabold">{{ $u->codigo }}</span>
                                            <span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>
                                        </div>
                                        <p class="mt-2 line-clamp-2 text-[11px] font-medium opacity-80">{{ $u->nombre }}</p>
                                        <p class="mt-1 text-[10px] font-semibold opacity-70">{{ $u->productos_distintos }} referencias</p>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 border-t border-slate-100 pt-4 text-[11px] font-medium text-slate-600">
                    <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-blue-500"></i>Producto terminado</span>
                    <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></i>Materia prima</span>
                    <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-orange-500"></i>Materiales</span>
                    <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-slate-300"></i>Paleta vacía</span>
                    <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-violet-500"></i>Envases</span>
                    <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-amber-500"></i>Mixta</span>
                </div>
            </section>

            <aside class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
                <h2 class="font-bold text-slate-900">Ubicación seleccionada</h2>
                <p class="mt-1 text-xs text-slate-500">Contenido y estado de la paleta.</p>
                <div id="exterior-empty" class="mt-6 rounded-xl bg-slate-50 px-4 py-12 text-center">
                    <div class="text-4xl text-slate-300">▦</div>
                    <p class="mt-3 text-sm font-semibold text-slate-500">Selecciona un espacio del plano</p>
                </div>
                <div id="exterior-detail" class="mt-4 hidden">
                    <div class="rounded-xl bg-slate-900 p-4 text-white">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-300">Código de ubicación</span>
                            <span id="detail-state" class="rounded-full bg-white/10 px-2 py-1 text-[10px] font-bold"></span>
                        </div>
                        <h3 id="detail-code" class="mt-1 text-2xl font-extrabold"></h3>
                        <p id="detail-name" class="text-xs text-slate-300"></p>
                        <p id="detail-zone" class="mt-2 text-xs text-slate-400"></p>
                    </div>
                    <div class="mt-4">
                        <div class="mb-2 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-800">Mercadería en la ubicación</h3>
                            <span id="detail-count" class="text-xs text-slate-500"></span>
                        </div>
                        <div id="detail-lines" class="space-y-2"></div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" disabled class="rounded-lg bg-indigo-600 px-3 py-2.5 text-xs font-bold text-white opacity-50" title="Se habilitará al conectar el flujo de asignación">＋ Asignar mercadería</button>
                        <button type="button" disabled class="rounded-lg border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-500 opacity-50" title="Se habilitará al conectar el flujo de salida">↓ Retirar mercadería</button>
                    </div>
                    <div class="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
                        Total registrado: <strong id="detail-total" class="text-slate-800"></strong>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.exterior-slot').forEach(slot => {
    slot.addEventListener('click', () => {
        document.querySelectorAll('.exterior-slot').forEach(x => x.classList.remove('ring-4','ring-indigo-400'));
        slot.classList.add('ring-4','ring-indigo-400');
        document.getElementById('exterior-empty').classList.add('hidden');
        document.getElementById('exterior-detail').classList.remove('hidden');
        document.getElementById('detail-code').textContent = slot.dataset.code;
        document.getElementById('detail-name').textContent = slot.dataset.name;
        document.getElementById('detail-zone').textContent = (slot.dataset.zone || 'Sin zona') + ' · ' + slot.dataset.type;
        document.getElementById('detail-state').textContent = slot.dataset.state;
        document.getElementById('detail-count').textContent = slot.dataset.count + ' referencias';
        document.getElementById('detail-total').textContent = Number(slot.dataset.total || 0).toLocaleString('es-PE') + ' unidades';
        const lines = JSON.parse(slot.dataset.lines || '[]');
        const target = document.getElementById('detail-lines');
        target.innerHTML = '';
        if (!lines.length) {
            target.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-center text-xs text-slate-500">Paleta vacía · Disponible para asignar mercadería.</div>';
            return;
        }
        lines.forEach(line => {
            const type = line.tipo_item === 'MATERIA_PRIMA' ? 'Materia prima' : 'Producto terminado';
            const cls = line.tipo_item === 'MATERIA_PRIMA'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                : 'border-blue-200 bg-blue-50 text-blue-800';
            const card = document.createElement('div');
            card.className = 'rounded-xl border p-3 ' + cls;
            const heading = document.createElement('div');
            heading.className = 'text-xs font-bold';
            heading.textContent = type;
            const qty = document.createElement('div');
            qty.className = 'mt-1 text-sm font-extrabold';
            qty.textContent = Number(line.cantidad || 0).toLocaleString('es-PE') + ' unidades';
            card.append(heading, qty);
            if (line.lote) {
                const lot = document.createElement('p');
                lot.className = 'mt-1 text-[11px]';
                lot.textContent = 'Lote: ' + line.lote;
                card.append(lot);
            }
            if (line.fecha_vencimiento) {
                const expiry = document.createElement('p');
                expiry.className = 'text-[11px]';
                expiry.textContent = 'Vence: ' + line.fecha_vencimiento;
                card.append(expiry);
            }
            target.append(card);
        });
    });
});
</script>
@endsection
