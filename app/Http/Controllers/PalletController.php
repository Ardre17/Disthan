<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PalletController extends Controller
{
    public function index()
    {
        return view('pallets.index');
    }

    public function configuracion()
    {
        return view('pallets.configuracion');
    }

    /**
     * Muestra las órdenes activas de supermercado disponibles para simular.
     */
    public function simulador(Request $request)
    {
        $ordenes = Order::with('client')
            ->whereRaw('UPPER(COALESCE(tipo_orden, \'\')) = ?', ['SUPERMERCADO'])
            ->whereRaw('UPPER(COALESCE(estado, \'\')) <> ?', ['COMPLETO'])
            ->orderByDesc('fecha_entrega')
            ->orderByDesc('id')
            ->get();

        $resultado = null;
        $ordenSeleccionada = null;

        if ($request->filled('orden')) {
            $ordenSeleccionada = $ordenes->firstWhere('id', (int) $request->orden);

            if (!$ordenSeleccionada) {
                return redirect()->route('pallets.simulador')
                    ->with('error', 'La orden seleccionada no está activa o no es una orden de supermercado.');
            }
        }

        return view('pallets.simulador', compact('ordenes', 'resultado', 'ordenSeleccionada'));
    }

    /**
     * Calcula una propuesta sin reservar ni descontar inventario.
     */
    public function simular(Request $request)
    {
        $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::with(['client', 'details.product.logistic'])
            ->findOrFail($request->order_id);

        if (strtoupper((string) $order->tipo_orden) !== 'SUPERMERCADO'
            || strtoupper((string) $order->estado) === 'COMPLETO') {
            return redirect()->route('pallets.simulador')
                ->with('error', 'Solo se pueden simular órdenes activas de supermercado.');
        }

        $stockRestante = [];
        $productos = [];
        $pallets = [];
        $advertencias = [];
        $totalUnidadesPreparables = 0;
        $totalUnidadesPendientes = 0;
        $totalCajas = 0;
        $totalPesoKg = 0;
        $numeroPallet = 1;

        foreach ($order->details as $detail) {
            $product = $detail->product;
            if (!$product) {
                $advertencias[] = 'Hay un detalle de la orden sin producto asociado (detalle #' . $detail->id . ').';
                continue;
            }

            $solicitadas = max(0, (float) $detail->cantidad_solicitada);
            $stockActual = max(0, (float) $product->stock);

            // El stock se comparte entre líneas si el mismo producto aparece más de una vez.
            if (!array_key_exists($product->id, $stockRestante)) {
                $stockRestante[$product->id] = $stockActual;
            }

            $preparables = min($solicitadas, $stockRestante[$product->id]);
            $stockRestante[$product->id] = max(0, $stockRestante[$product->id] - $preparables);
            $pendientes = max(0, $solicitadas - $preparables);

            $unidadesPorCaja = max(1, (int) ($product->cantidad_por_caja ?: 1));
            $cajas = $preparables / $unidadesPorCaja;
            $cajasSolicitadas = $solicitadas / $unidadesPorCaja;
            $logistica = $product->logistic;
            $capacidad = (float) ($logistica?->max_cajas_pallet ?? 0);
            $capacidadValida = $logistica && $logistica->activo && $capacidad > 0;

            if ($preparables > 0) {
                if ($capacidadValida) {
                    $cantidadPalletsProducto = (int) ceil($cajas / $capacidad);
                    $metodo = 'Capacidad logística registrada';
                } else {
                    // Sin capacidad validada no se presume que los SKU puedan compartir pallet.
                    $cantidadPalletsProducto = 1;
                    $metodo = 'Estimación provisional: falta capacidad logística';
                    $advertencias[] = $product->nombre . ': no tiene una capacidad de cajas por pallet activa. Se considera provisionalmente 1 pallet para este producto.';
                }

                for ($i = 0; $i < $cantidadPalletsProducto; $i++) {
                    $cajasEnPallet = $capacidadValida
                        ? min($capacidad, max(0, $cajas - ($i * $capacidad)))
                        : $cajas;

                    $pallets[] = [
                        'numero' => $numeroPallet++,
                        'producto' => $product->nombre,
                        'sku' => $product->sku,
                        'cajas' => $cajasEnPallet,
                        'capacidad' => $capacidadValida ? $capacidad : null,
                        'metodo' => $metodo,
                    ];
                }
            } else {
                $cantidadPalletsProducto = 0;
                $metodo = 'Sin stock disponible';
            }

            $pesoKg = ($preparables * (float) ($product->peso ?? 0)) / 1000;

            $productos[] = [
                'nombre' => $product->nombre,
                'sku' => $product->sku,
                'solicitadas' => $solicitadas,
                'stock_inicial' => $stockActual,
                'preparables' => $preparables,
                'pendientes' => $pendientes,
                'unidades_por_caja' => $unidadesPorCaja,
                'cajas_solicitadas' => $cajasSolicitadas,
                'cajas' => $cajas,
                'peso_kg' => $pesoKg,
                'pallets' => $cantidadPalletsProducto,
                'capacidad' => $capacidadValida ? $capacidad : null,
                'metodo' => $metodo,
            ];

            $totalUnidadesPreparables += $preparables;
            $totalUnidadesPendientes += $pendientes;
            $totalCajas += $cajas;
            $totalPesoKg += $pesoKg;
        }

        $resultado = [
            'productos' => $productos,
            'pallets' => $pallets,
            'total_pallets' => count($pallets),
            'total_unidades_preparables' => $totalUnidadesPreparables,
            'total_unidades_pendientes' => $totalUnidadesPendientes,
            'total_cajas' => $totalCajas,
            'total_peso_kg' => $totalPesoKg,
            'advertencias' => array_values(array_unique($advertencias)),
            'supera_limite' => count($pallets) > 16,
            'fecha_simulacion' => now(),
        ];

        $ordenes = Order::with('client')
            ->whereRaw('UPPER(COALESCE(tipo_orden, \'\')) = ?', ['SUPERMERCADO'])
            ->whereRaw('UPPER(COALESCE(estado, \'\')) <> ?', ['COMPLETO'])
            ->orderByDesc('fecha_entrega')
            ->orderByDesc('id')
            ->get();

        return view('pallets.simulador', [
            'ordenes' => $ordenes,
            'resultado' => $resultado,
            'ordenSeleccionada' => $order,
        ]);
    }

    /**
     * Mantiene la ruta antigua sin depender del modelo inexistente PalletType.
     */
    public function generar(Order $order)
    {
        return redirect()->route('pallets.simulador', ['orden' => $order->id]);
    }

    public function destroyDetalle($detalle)
    {
        $palletDetalle = \App\Models\PalletDetail::findOrFail($detalle);
        $pallet = $palletDetalle->pallet;
        $order = $pallet?->order;

        if ($order && $order->estado === 'COMPLETO') {
            return back()->with('error', 'No se puede modificar una exportación cerrada.');
        }

        $producto = $palletDetalle->product?->nombre ?? 'Producto';
        $cantidad = $palletDetalle->cantidad_cajas;
        $palletDetalle->delete();

        return back()->with('success', "Se eliminaron {$cantidad} cajas de {$producto} del Pallet {$pallet->orden}.");
    }
}
