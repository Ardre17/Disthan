<?php

namespace App\Http\Controllers;

use App\Services\SupplyMaterialService;
use App\Models\SupplyOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Services\SupplyDispatchService;

class SupplyOrderController extends Controller
{
   public function create()
{
    return view('supply-orders.create');
}

    public function materials(
        Request $request,
        SupplyMaterialService $materialService
    ) {
        $search = $request->input('search');

        $materials = $materialService->all($search);

        return response()->json([
            'success' => true,
            'data' => $materials,
        ]);
    }
    public function store(Request $request)
{
    $request->validate([
        'planta' => 'required|string|max:255',
        'fecha_solicitud' => 'required|date',
        'fecha_requerida' => 'nullable|date',
        'lote' => 'nullable|string|max:255',
        'observaciones' => 'nullable|string',

        'materiales' => 'required|array|min:1',

        'materiales.*.tipo' => 'required|in:LABEL,STICKER,PRECINTO,CAJA',
        'materiales.*.id' => 'required|integer|min:1',
        'materiales.*.cantidad' => 'required|numeric|min:0.01',
    ]);

    try {

        DB::beginTransaction();

        /*
        |--------------------------------------------------------------------------
        | Generar número de orden
        |--------------------------------------------------------------------------
        */

        $ultimaOrden = SupplyOrder::orderByDesc('id')->first();

        $siguienteNumero = $ultimaOrden
            ? $ultimaOrden->id + 1
            : 1;

        $numeroOrden = 'AB-' . str_pad(
            $siguienteNumero,
            6,
            '0',
            STR_PAD_LEFT
        );


        /*
        |--------------------------------------------------------------------------
        | Crear orden
        |--------------------------------------------------------------------------
        */

        $orden = SupplyOrder::create([
            'numero_orden' => $numeroOrden,
            'planta' => $request->planta,
            'fecha_solicitud' => $request->fecha_solicitud,
            'fecha_requerida' => $request->fecha_requerida,
            'lote' => $request->lote,
            'estado' => 'PENDIENTE',
            'observaciones' => $request->observaciones,
            'user_id' => auth()->id(),

            // Estos campos quedan sin utilizar porque
            // una orden puede contener varios productos.
            'product_id' => null,
            'cantidad_produccion' => null,
        ]);


        /*
        |--------------------------------------------------------------------------
        | Guardar materiales
        |--------------------------------------------------------------------------
        */

        foreach ($request->materiales as $material) {

            $orden->items()->create([
                'tipo_material' => $material['tipo'],
                'material_id' => $material['id'],
                'cantidad_solicitada' => $material['cantidad'],
            ]);

        }


        DB::commit();


        return redirect()
            ->route('supply-orders.create')
            ->with(
                'success',
                "La orden {$numeroOrden} fue creada correctamente."
            );


    } catch (\Throwable $e) {

        DB::rollBack();

        return back()
            ->withInput()
            ->withErrors([
                'error' => 'No se pudo crear la orden: ' . $e->getMessage()
            ]);

    }
}
public function index(Request $request)
{
    $query = SupplyOrder::with([
        'items.dispatchItems'
    ]);

    // Buscar por número de orden o planta
    if ($request->filled('search')) {
        $search = $request->search;

        $query->where(function ($q) use ($search) {
            $q->where('numero_orden', 'ILIKE', "%{$search}%")
              ->orWhere('planta', 'ILIKE', "%{$search}%");
        });
    }

    // Filtro por estado
    if ($request->filled('estado')) {
        $query->where('estado', $request->estado);
    }

    // Filtro por planta
    if ($request->filled('planta')) {
        $query->where('planta', $request->planta);
    }

    // Filtro fecha desde
    if ($request->filled('fecha_desde')) {
        $query->whereDate(
            'fecha_solicitud',
            '>=',
            $request->fecha_desde
        );
    }

    // Filtro fecha hasta
    if ($request->filled('fecha_hasta')) {
        $query->whereDate(
            'fecha_solicitud',
            '<=',
            $request->fecha_hasta
        );
    }

    $ordenes = $query
        ->orderByDesc('id')
        ->paginate(15)
        ->withQueryString();


    // KPIs
    $pendientes = SupplyOrder::where('estado', 'PENDIENTE')->count();

    $parciales = SupplyOrder::where('estado', 'PARCIAL')->count();

    $completadas = SupplyOrder::where('estado', 'COMPLETADA')->count();

    $salidasHoy = \App\Models\SupplyDispatch::whereDate(
        'fecha_salida',
        today()
    )->count();


    // Plantas para el filtro
    $plantas = SupplyOrder::query()
        ->whereNotNull('planta')
        ->select('planta')
        ->distinct()
        ->orderBy('planta')
        ->pluck('planta');


    return view('supply-orders.index', compact(
        'ordenes',
        'pendientes',
        'parciales',
        'completadas',
        'salidasHoy',
        'plantas'
    ));
}

public function edit(SupplyOrder $supplyOrder)
{
    $supplyOrder->load(['items.dispatchItems']);

    $items = $supplyOrder->items->map(function ($item) {
        $entregado = (float) $item->dispatchItems->sum('cantidad');

        return [
            'order_item_id' => $item->id,
            'tipo' => $item->tipo_material,
            'id' => $item->material_id,
            'nombre' => 'Material #' . $item->material_id,
            'detalle' => 'Material registrado en la orden',
            'cantidad' => (float) $item->cantidad_solicitada,
            'entregado' => $entregado,
            'pendiente' => max(0, (float) $item->cantidad_solicitada - $entregado),
            'bloqueado' => $entregado > 0,
        ];
    })->values();

    return view('supply-orders.edit', compact('supplyOrder', 'items'));
}

public function update(Request $request, SupplyOrder $supplyOrder)
{
    $validated = $request->validate([
        'planta' => 'required|string|max:255',
        'fecha_solicitud' => 'required|date',
        'fecha_requerida' => 'nullable|date',
        'lote' => 'nullable|string|max:255',
        'observaciones' => 'nullable|string|max:5000',
        'materiales' => 'required|array|min:1',
        'materiales.*.order_item_id' => 'nullable|integer|min:1',
        'materiales.*.tipo' => 'required|in:LABEL,STICKER,PRECINTO,CAJA',
        'materiales.*.id' => 'required|integer|min:1',
        'materiales.*.cantidad' => 'required|numeric|min:0.01',
    ]);

    try {
        DB::transaction(function () use ($validated, $supplyOrder) {
            $orden = SupplyOrder::whereKey($supplyOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            $itemsActuales = $orden->items()
                ->with('dispatchItems')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $vistos = [];
            $itemsConservar = [];

            foreach ($validated['materiales'] as $material) {
                $clave = $material['tipo'] . ':' . $material['id'];

                if (isset($vistos[$clave])) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'materiales' => 'No puedes agregar dos veces el mismo material a la orden.',
                    ]);
                }
                $vistos[$clave] = true;

                $cantidad = (float) $material['cantidad'];
                $orderItemId = $material['order_item_id'] ?? null;

                if ($orderItemId) {
                    $item = $itemsActuales->get((int) $orderItemId);

                    if (!$item) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'materiales' => 'Uno de los materiales no pertenece a esta orden.',
                        ]);
                    }

                    // El material de una línea existente no se puede sustituir:
                    // se conserva la relación con el historial de despachos.
                    if (
                        $item->tipo_material !== $material['tipo'] ||
                        (int) $item->material_id !== (int) $material['id']
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'materiales' => 'No se puede cambiar el material de una línea existente. Agrega una nueva línea si necesitas otro material.',
                        ]);
                    }

                    $entregado = (float) $item->dispatchItems->sum('cantidad');

                    if ($cantidad < $entregado) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'materiales' => "La cantidad solicitada de {$item->tipo_material} #{$item->material_id} no puede ser menor a lo ya entregado ({$entregado}).",
                        ]);
                    }

                    $item->update(['cantidad_solicitada' => $cantidad]);
                    $itemsConservar[] = $item->id;
                } else {
                    $nuevo = $orden->items()->create([
                        'tipo_material' => $material['tipo'],
                        'material_id' => $material['id'],
                        'cantidad_solicitada' => $cantidad,
                    ]);
                    $itemsConservar[] = $nuevo->id;
                }
            }

            // Solo se eliminan líneas omitidas que nunca tuvieron entregas.
            foreach ($itemsActuales as $item) {
                if (in_array($item->id, $itemsConservar, true)) {
                    continue;
                }

                $entregado = (float) $item->dispatchItems->sum('cantidad');

                if ($entregado > 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'materiales' => "No se puede retirar {$item->tipo_material} #{$item->material_id}: tiene {$entregado} unidades entregadas y un historial asociado.",
                    ]);
                }

                $item->delete();
            }

            $orden->update([
                'planta' => $validated['planta'],
                'fecha_solicitud' => $validated['fecha_solicitud'],
                'fecha_requerida' => $validated['fecha_requerida'] ?? null,
                'lote' => $validated['lote'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            // Recalcular el estado si la edición vuelve a generar unidades pendientes.
            $orden->load('items');
            $todosCompletos = true;
            $algunoEntregado = false;

            foreach ($orden->items as $itemActualizado) {
                $entregadoActual = (float) $itemActualizado->dispatchItems()->sum('cantidad');
                $solicitadoActual = (float) $itemActualizado->cantidad_solicitada;

                if ($entregadoActual > 0) {
                    $algunoEntregado = true;
                }
                if ($entregadoActual < $solicitadoActual) {
                    $todosCompletos = false;
                }
            }

            $orden->estado = $todosCompletos
                ? 'COMPLETADA'
                : ($algunoEntregado ? 'PARCIAL' : 'PENDIENTE');
            $orden->save();
        });

        return redirect()
            ->route('supply-orders.show', $supplyOrder)
            ->with('success', "La orden {$supplyOrder->numero_orden} fue actualizada correctamente. El historial de salidas se conservó.");
    } catch (\Illuminate\Validation\ValidationException $e) {
        throw $e;
    } catch (\Throwable $e) {
        report($e);

        return back()->withInput()->withErrors([
            'error' => 'No se pudo actualizar la orden: ' . $e->getMessage(),
        ]);
    }
}

public function show(SupplyOrder $supplyOrder)
{
    $supplyOrder->load([
        'items.dispatchItems.dispatch',
        'dispatches',
        'user',
    ]);

    return view(
        'supply-orders.show',
        compact('supplyOrder')
    );
}
public function destroy(SupplyOrder $supplyOrder)
{
    /*
    |--------------------------------------------------------------------------
    | No permitir eliminar órdenes que ya tengan salidas
    |--------------------------------------------------------------------------
    */

    if ($supplyOrder->dispatches()->exists()) {

        return back()->withErrors([
            'error' => 'No se puede eliminar esta orden porque ya tiene salidas registradas.'
        ]);

    }


    DB::beginTransaction();

    try {

        $numeroOrden = $supplyOrder->numero_orden;

        /*
        |--------------------------------------------------------------------------
        | Eliminar materiales de la orden
        |--------------------------------------------------------------------------
        */

        $supplyOrder->items()->delete();

        /*
        |--------------------------------------------------------------------------
        | Eliminar orden
        |--------------------------------------------------------------------------
        */

        $supplyOrder->delete();

        DB::commit();


        return redirect()
            ->route('supply-orders.index')
            ->with(
                'success',
                "La orden {$numeroOrden} fue eliminada correctamente."
            );


    } catch (\Throwable $e) {

        DB::rollBack();

        return back()->withErrors([
            'error' => 'No se pudo eliminar la orden: ' . $e->getMessage()
        ]);

    }
}
public function createDispatch(SupplyOrder $supplyOrder)
{
    $supplyOrder->load([
        'items.dispatchItems'
    ]);

    return view(
        'supply-orders.dispatch',
        compact('supplyOrder')
    );
}
public function storeDispatch(
    Request $request,
    SupplyOrder $supplyOrder,
    SupplyDispatchService $dispatchService
) {
    $request->validate([
        'cantidades' => 'required|array',
        'observaciones' => 'nullable|string|max:500',
    ]);

    try {

        $salida = $dispatchService->registrar(
            $supplyOrder,
            $request->input('cantidades', []),
            $request->input('observaciones')
        );

        return redirect()
            ->route(
                'supply-orders.show',
                $supplyOrder
            )
            ->with(
                'success',
                "Salida {$salida->numero_salida} registrada correctamente."
            );

    } catch (\Illuminate\Validation\ValidationException $e) {

        throw $e;

    } catch (\Throwable $e) {

        report($e);

        return back()
            ->withInput()
            ->withErrors([
                'error' =>
                    'No se pudo registrar la salida: '
                    . $e->getMessage()
            ]);
    }
}
}