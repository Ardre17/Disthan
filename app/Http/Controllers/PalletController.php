<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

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
        $ordenes = $this->ordenesActivas();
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

    public function simular(Request $request)
    {
        $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::with(['client', 'details.product.logistic'])->findOrFail($request->order_id);

        if (!$this->esOrdenSimulable($order)) {
            return redirect()->route('pallets.simulador')
                ->with('error', 'Solo se pueden simular órdenes activas de supermercado.');
        }

        $resultado = $this->calcularResultado($order);
        $ordenes = $this->ordenesActivas();

        return view('pallets.simulador', compact('ordenes', 'resultado') + ['ordenSeleccionada' => $order]);
    }

    /**
     * Genera un PDF A4 independiente de la vista de pantalla.
     * Recalcula con el stock actual al momento de descargar.
     */
    public function pdf(Order $order)
    {
        $order->load(['client', 'details.product.logistic']);

        abort_unless($this->esOrdenSimulable($order), 404);

        $resultado = $this->calcularResultado($order);
        $pdf = Pdf::loadView('pallets.pdf', [
            'orden' => $order,
            'resultado' => $resultado,
        ])->setPaper('a4', 'portrait');

        $numero = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($order->numero_orden ?? $order->id));

        return $pdf->download('Simulacion-Pallets-' . $numero . '.pdf');
    }

    private function ordenesActivas()
    {
        return Order::with('client')
            ->whereRaw("UPPER(COALESCE(tipo_orden, '')) = ?", ['SUPERMERCADO'])
            ->whereRaw("UPPER(COALESCE(estado, '')) <> ?", ['COMPLETO'])
            ->orderByDesc('fecha_entrega')
            ->orderByDesc('id')
            ->get();
    }

    private function esOrdenSimulable(Order $order): bool
    {
        return strtoupper((string) $order->tipo_orden) === 'SUPERMERCADO'
            && strtoupper((string) $order->estado) !== 'COMPLETO';
    }

    private function calcularResultado(Order $order): array
    {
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
        $pallets = array_values($grupos);
        $prediccion = null;

        // Si la orden todavía no tiene pallets asignados, estimar usando órdenes
        // históricas del mismo cliente (SPSA/VEA u otro supermercado), sin inventar
        // la composición de cada pallet.
        if (!count($pallets)) {
            $historico = DB::table('orders as o')
                ->join('order_details as od', 'od.order_id', '=', 'o.id')
                ->join('products as p', 'p.id', '=', 'od.product_id')
                ->where('o.client_id', $order->client_id)
                ->where('o.id', '<>', $order->id)
                ->whereRaw("UPPER(COALESCE(o.tipo_orden, '')) = 'SUPERMERCADO'")
                ->whereNotNull('od.paleta')
                ->whereRaw("TRIM(od.paleta) <> ''")
                ->whereRaw('COALESCE(p.cantidad_por_caja, 0) > 0')
                ->selectRaw('o.id as order_id, od.paleta, SUM(od.cantidad_solicitada::numeric / NULLIF(p.cantidad_por_caja, 0)) as cajas_pallet')
                ->groupBy('o.id', 'od.paleta')
                ->havingRaw('SUM(od.cantidad_solicitada::numeric / NULLIF(p.cantidad_por_caja, 0)) > 0')
                ->get();

            $cargasHistoricas = $historico->pluck('cajas_pallet')->map(fn($v) => (float) $v)->filter(fn($v) => $v > 0)->sort()->values()->all();
            if (count($cargasHistoricas) >= 3 && $totales['cajas'] > 0) {
                $mediana = $this->percentil($cargasHistoricas, 0.50);
                $p25 = $this->percentil($cargasHistoricas, 0.25);
                $p75 = $this->percentil($cargasHistoricas, 0.75);
                $estimado = max(1, (int) ceil($totales['cajas'] / max(1, $mediana)));
                $minimo = max(1, (int) ceil($totales['cajas'] / max(1, $p75)));
                $maximo = max($estimado, (int) ceil($totales['cajas'] / max(1, $p25)));
                $prediccion = [
                    'pallets_estimados' => $estimado,
                    'minimo' => min($minimo, $maximo),
                    'maximo' => $maximo,
                    'cajas_mediana_historica' => $mediana,
                    'pallets_historicos_analizados' => count($cargasHistoricas),
                    'tipo' => 'historica',
                ];
                $advertencias[] = 'Estimación estadística basada en la mediana y dispersión de cajas por pallet de órdenes anteriores del mismo cliente. No define todavía la composición SKU por pallet; validar dimensiones, peso y estabilidad antes de preparar.';
            } else {
                $advertencias[] = 'No hay suficientes pallets históricos comparables de este cliente para calcular una estimación fiable. Se muestran las cantidades disponibles, pero no se inventa un total de pallets.';
            }
        }

        return [
            'productos' => $productos,
            'pallets' => $pallets,
            'sin_asignacion' => $sinAsignacion,
            'total_pallets' => count($pallets),
            'prediccion' => $prediccion,
            'total_unidades_preparables' => $totales['unidades_preparables'],
            'total_unidades_pendientes' => $totales['unidades_pendientes'],
            'total_cajas' => $totales['cajas'],
            'total_peso_kg' => $totales['peso_kg'],
            'advertencias' => array_values(array_unique($advertencias)),
            'supera_limite' => ($prediccion['pallets_estimados'] ?? count($pallets)) > 16,
            'fecha_simulacion' => now(),
        ];

    }

    /** Percentil lineal simple sobre valores ya ordenados. */
    private function percentil(array $valores, float $p): float
    {
        $n = count($valores);
        if ($n === 0) return 0;
        if ($n === 1) return (float) $valores[0];
        $pos = ($n - 1) * $p;
        $inferior = (int) floor($pos);
        $superior = (int) ceil($pos);
        if ($inferior === $superior) return (float) $valores[$inferior];
        $peso = $pos - $inferior;
        return (float) $valores[$inferior] * (1 - $peso) + (float) $valores[$superior] * $peso;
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
