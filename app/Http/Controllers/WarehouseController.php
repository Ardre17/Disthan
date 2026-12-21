<?php

namespace App\Http\Controllers;

use App\Models\WarehouseLocation;
use App\Models\WarehouseStock;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseController extends Controller
{
    public function index()
    {
        // Una única ubicación especial para almacenamiento libre de picking.
        WarehouseLocation::firstOrCreate(
            ['tipo' => 'PICKING'],
            [
                'nivel' => 1,
                'fila' => 'P',
                'espacio' => 1,
                'slot' => 1,
                'product_id' => null,
                'cantidad' => 0,
                'observaciones' => 'Ubicación especial de almacenamiento libre.',
            ]
        );

        // Crear A5 únicamente en el Nivel 1, con dos espacios administrables.
        // firstOrCreate evita duplicar ubicaciones si ya existen.
        foreach ([1, 2] as $slotA5) {
            WarehouseLocation::firstOrCreate(
                [
                    'tipo' => 'RACK',
                    'nivel' => 1,
                    'fila' => 'A',
                    'espacio' => 5,
                    'slot' => $slotA5,
                ],
                [
                    'product_id' => null,
                    'cantidad' => 0,
                    'observaciones' => null,
                ]
            );
        }

        $locations = WarehouseLocation::with([
            'existencias.product'
        ])->get();

        $picking = $locations->firstWhere('tipo', 'PICKING');
        $mapLocations = $locations->where('tipo', '!=', 'PICKING');

        $racks = $locations->where('tipo', 'RACK')
            ->keyBy(fn ($l) => "{$l->nivel}-{$l->fila}-{$l->espacio}-{$l->slot}");

        $rotacion = $locations->where('tipo', 'ROTACION')
            ->keyBy(fn ($l) => "{$l->nivel}-{$l->espacio}");

        $products = Product::where('activo', true)
            ->orderBy('nombre')
            ->get([
                'id', 'nombre', 'sku', 'stock', 'stock_minimo',
                'lote', 'fecha_vencimiento', 'marca'
            ]);

        $totalSlots = $mapLocations->count();

        $ocupados = $mapLocations->filter(
            fn ($location) => $location->existencias->contains(
                fn ($item) => (float) $item->cantidad > 0
            )
        )->count();

        $libres = $totalSlots - $ocupados;

        $productosDistintos = $mapLocations
            ->flatMap(fn ($location) => $location->existencias->pluck('product_id'))
            ->unique()
            ->count();

        $totalUbicado = $mapLocations
            ->flatMap(fn ($location) => $location->existencias)
            ->sum(fn ($item) => (float) $item->cantidad);

        return view('warehouse.index', compact(
            'racks',
            'rotacion',
            'picking',
            'products',
            'totalSlots',
            'ocupados',
            'libres',
            'productosDistintos',
            'totalUbicado'
        ));
    }

    /**
     * Guarda las partidas de una ubicación.
     * No modifica el stock global de products.
     */
    public function assign(Request $request, WarehouseLocation $location)
    {
        $validated = $request->validate([
            'partidas' => ['required', 'array', 'min:1'],
            'partidas.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id'
            ],
            'partidas.*.cantidad' => [
                'required',
                'numeric',
                'gt:0'
            ],
            'partidas.*.lote' => [
                'nullable',
                'string',
                'max:100'
            ],
            'partidas.*.fecha_vencimiento' => [
                'nullable',
                'date'
            ],
            'partidas.*.observaciones' => [
                'nullable',
                'string',
                'max:500'
            ],
            'observaciones' => [
                'nullable',
                'string',
                'max:500'
            ],
        ]);

        DB::transaction(function () use ($location, $validated) {
            $location = WarehouseLocation::whereKey($location->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Agrupar cantidades nuevas por producto.
            $nuevasCantidades = collect($validated['partidas'])
                ->groupBy('product_id')
                ->map(fn ($items) => $items->sum(
                    fn ($item) => (float) $item['cantidad']
                ));

            foreach ($nuevasCantidades as $productId => $cantidadNueva) {
                $product = Product::whereKey($productId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Cantidad actualmente ubicada fuera de esta ubicación.
                $cantidadEnOtrasUbicaciones = WarehouseStock::where(
                    'product_id',
                    $productId
                )
                    ->where('ubicacion_id', '!=', $location->id)
                    ->sum('cantidad');

                $totalPropuesto = (float) $cantidadEnOtrasUbicaciones
                    + (float) $cantidadNueva;

                if ($totalPropuesto > (float) $product->stock) {
                    throw ValidationException::withMessages([
                        'partidas' =>
                            "El producto {$product->nombre} tiene un stock global de "
                            . "{$product->stock}, pero con esta asignación se ubicarían "
                            . number_format($totalPropuesto, 2) . " unidades. "
                            . "Verifica el stock antes de continuar."
                    ]);
                }
            }

            // Reemplazar las partidas de esta ubicación.
            WarehouseStock::where('ubicacion_id', $location->id)->delete();

            foreach ($validated['partidas'] as $partida) {
                $product = Product::findOrFail($partida['product_id']);

                WarehouseStock::create([
                    'ubicacion_id' => $location->id,
                    'product_id' => $product->id,
                    'lote' => $partida['lote'] ?? $product->lote,
                    'fecha_vencimiento' =>
                        $partida['fecha_vencimiento']
                        ?? $product->fecha_vencimiento,
                    'cantidad' => $partida['cantidad'],
                    'observaciones' => $partida['observaciones'] ?? null,
                ]);
            }

            // Mantener los campos antiguos sin asignación para evitar
            // que la aplicación siga interpretando una sola partida.
            $location->update([
                'product_id' => null,
                'cantidad' => 0,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Partidas guardadas correctamente en la ubicación.',
        ]);
    }

    /**
     * Vacía una ubicación y elimina sus partidas.
     * No modifica el stock global del producto.
     */
    public function clear(WarehouseLocation $location)
    {
        DB::transaction(function () use ($location) {
            $location = WarehouseLocation::whereKey($location->id)
                ->lockForUpdate()
                ->firstOrFail();

            WarehouseStock::where('ubicacion_id', $location->id)->delete();

            $location->update([
                'product_id' => null,
                'cantidad' => 0,
                'observaciones' => null,
            ]);
        });

        return redirect()
            ->route('warehouse.index')
            ->with('success', 'Ubicación vaciada correctamente.');
    }
}
