<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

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

    public function simulador(Request $request)
    {
        $ordenes = Order::with('client')
            ->whereRaw("UPPER(COALESCE(tipo_orden, '')) = ?", ['SUPERMERCADO'])
            ->whereRaw("UPPER(COALESCE(estado, '')) <> ?", ['COMPLETO'])
            ->orderByDesc('fecha_entrega')
            ->orderByDesc('id')
            ->get();

        $resultado = null;
        $ordenSeleccionada = null;

        if ($request->filled('orden')) {
            $ordenSeleccionada = $ordenes->firstWhere('id', (int) $request->orden);
            if (!$ordenSeleccionada) {
                return redirect()->route('pallets.simulador')
                    ->with('error', 'La orden seleccionada no está activa o no es de supermercado.');
            }
        }

        return view('pallets.simulador', compact('ordenes', 'resultado', 'ordenSeleccionada'));
    }

    /** Simula con stock actual y conserva los grupos históricos P01, P02, etc. */
    public function simular(Request $request)
    {
        $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::with(['client', 'details.product.logistic'])->findOrFail($request->order_id);

        if (strtoupper((string) $order->tipo_orden) !== 'SUPERMERCADO'
            || strtoupper((string) $order->estado) === 'COMPLETO') {
            return redirect()->route('pallets.simulador')
                ->with('error', 'Solo se pueden simular órdenes activas de supermercado.');
        }

        $stockRestante = [];
        $productos = [];
        $grupos = [];
        $sinAsignacion = [];
        $advertencias = [];
        $totales = [
            'unidades_preparables' => 0,
            'unidades_pendientes' => 0,
            'cajas' => 0,
            'peso_kg' => 0,
        ];

        foreach ($order->details as $detail) {
            $product = $detail->product;
            if (!$product) {
                $advertencias[] = 'Detalle #' . $detail->id . ' no tiene producto asociado.';
                continue;
            }

            $solicitadas = max(0, (float) $detail->cantidad_solicitada);
            $stockInicial = max(0, (float) $product->stock);
            $stockRestante[$product->id] ??= $stockInicial;
            $preparables = min($solicitadas, $stockRestante[$product->id]);
            $stockRestante[$product->id] = max(0, $stockRestante[$product->id] - $preparables);
            $pendientes = max(0, $solicitadas - $preparables);
            $unidadesCaja = max(1, (int) ($product->cantidad_por_caja ?: 1));
            $cajas = $preparables / $unidadesCaja;
            $pesoKg = ($preparables * (float) ($product->peso ?? 0)) / 1000;
            $palletHistorico = trim((string) ($detail->paleta ?? ''));

            $fila = [
                'detalle_id' => $detail->id,
                'nombre' => $product->nombre,
                'sku' => $product->sku,
                'solicitadas' => $solicitadas,
                'stock_inicial' => $stockInicial,
                'preparables' => $preparables,
                'pendientes' => $pendientes,
                'unidades_por_caja' => $unidadesCaja,
                'cajas' => $cajas,
                'peso_kg' => $pesoKg,
                'pallet_historico' => $palletHistorico ?: null,
            ];
            $productos[] = $fila;

            $totales['unidades_preparables'] += $preparables;
            $totales['unidades_pendientes'] += $pendientes;
            $totales['cajas'] += $cajas;
            $totales['peso_kg'] += $pesoKg;

            if ($preparables <= 0) {
                continue;
            }

            if ($palletHistorico !== '') {
                if (!isset($grupos[$palletHistorico])) {
                    $grupos[$palletHistorico] = [
                        'codigo' => $palletHistorico,
                        'productos' => [],
                        'total_cajas' => 0,
                        'peso_kg' => 0,
                    ];
                }
                $grupos[$palletHistorico]['productos'][] = $fila;
                $grupos[$palletHistorico]['total_cajas'] += $cajas;
                $grupos[$palletHistorico]['peso_kg'] += $pesoKg;
            } else {
                $sinAsignacion[] = $fila;
            }
        }

        ksort($grupos, SORT_NATURAL);
        if (count($sinAsignacion)) {
            $advertencias[] = count($sinAsignacion) . ' producto(s) preparables no tienen pallet histórico asignado. Se muestran aparte y no se inventa una ubicación ni se suman como pallets.';
        }
        if (!count($grupos)) {
            $advertencias[] = 'Esta orden no tiene grupos históricos de pallets. No es posible calcular un total fiable sin reglas logísticas completas.';
        }

        $pallets = array_values($grupos);
        $resultado = [
            'productos' => $productos,
            'pallets' => $pallets,
            'sin_asignacion' => $sinAsignacion,
            'total_pallets' => count($pallets),
            'total_unidades_preparables' => $totales['unidades_preparables'],
            'total_unidades_pendientes' => $totales['unidades_pendientes'],
            'total_cajas' => $totales['cajas'],
            'total_peso_kg' => $totales['peso_kg'],
            'advertencias' => array_values(array_unique($advertencias)),
            'supera_limite' => count($pallets) > 16,
            'fecha_simulacion' => now(),
        ];

        $ordenes = Order::with('client')
            ->whereRaw("UPPER(COALESCE(tipo_orden, '')) = ?", ['SUPERMERCADO'])
            ->whereRaw("UPPER(COALESCE(estado, '')) <> ?", ['COMPLETO'])
            ->orderByDesc('fecha_entrega')->orderByDesc('id')->get();

        return view('pallets.simulador', compact('ordenes', 'resultado') + ['ordenSeleccionada' => $order]);
    }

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
