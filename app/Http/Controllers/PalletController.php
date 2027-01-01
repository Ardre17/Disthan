<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
     * Fano propone una distribución orientativa para órdenes sin pallets históricos.
     * Laravel valida las cantidades y evita que la IA invente SKU o exceda las cajas preparables.
     */
    public function analizarConFano(Request $request)
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::with(['client', 'details.product.logistic'])->findOrFail($data['order_id']);
        abort_unless($this->esOrdenSimulable($order), 403, 'Solo se pueden analizar órdenes activas de supermercado.');

        if (!config('openai.api_key')) {
            return response()->json(['message' => 'No se encontró OPENAI_API_KEY en la configuración de DISTAN.'], 503);
        }

        $resultado = $this->calcularResultado($order);
        if (count($resultado['pallets']) > 0) {
            return response()->json(['message' => 'Esta orden ya tiene pallets históricos. Se conserva esa distribución y no se reemplaza con una propuesta de IA.'], 422);
        }
        if (empty($resultado['productos'])) {
            return response()->json(['message' => 'La orden no contiene productos para distribuir.'], 422);
        }

        $historico = DB::table('orders as o')
            ->join('order_details as od', 'od.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->where('o.client_id', $order->client_id)
            ->where('o.id', '<>', $order->id)
            ->whereRaw("UPPER(COALESCE(o.tipo_orden, '')) = 'SUPERMERCADO'")
            ->whereNotNull('od.paleta')
            ->whereRaw("TRIM(od.paleta) <> ''")
            ->select('o.numero_orden', 'od.paleta', 'p.sku', 'p.nombre')
            ->selectRaw('SUM(od.cantidad_solicitada::numeric / NULLIF(p.cantidad_por_caja, 0)) AS cajas')
            ->whereRaw('COALESCE(p.cantidad_por_caja, 0) > 0')
            ->groupBy('o.id', 'o.numero_orden', 'od.paleta', 'p.id', 'p.sku', 'p.nombre')
            ->orderByDesc('o.id')
            ->limit(500)
            ->get()
            ->groupBy(fn ($row) => ($row->numero_orden ?: 'ORD-'.$order->client_id).' / '.$row->paleta)
            ->map(fn ($items, $pallet) => [
                'pallet_historico' => $pallet,
                'productos' => $items->map(fn ($item) => [
                    'sku' => $item->sku,
                    'producto' => $item->nombre,
                    'cajas' => round((float) $item->cajas, 2),
                ])->values()->all(),
            ])->values()->all();

        $productosIA = collect($resultado['productos'])->filter(fn ($p) => $p['preparables'] > 0)->map(fn ($p) => [
            'sku' => (string) ($p['sku'] ?? ''),
            'nombre' => $p['nombre'],
            'cajas_preparables' => round((float) $p['cajas'], 2),
            'unidades_preparables' => (int) round($p['preparables']),
            'peso_total_kg' => round((float) $p['peso_kg'], 2),
            'unidades_por_caja' => (int) $p['unidades_por_caja'],
            'categoria' => $p['categoria'] ?? null,
            'logistica_registrada' => $p['logistica'] ?? null,
        ])->values()->all();

        $payload = [
            'orden' => $order->numero_orden ?? ('#'.$order->id),
            'cliente' => $order->client?->nombre_comercial ?? $order->client?->razon_social ?? 'Supermercado',
            'productos_disponibles' => $productosIA,
            'total_cajas_preparables' => round((float) $resultado['total_cajas'], 2),
            'total_peso_kg' => round((float) $resultado['total_peso_kg'], 2),
            'estimacion_historica' => $resultado['prediccion'],
            'pallets_historicos_comparables' => $historico,
        ];

        $prompt = "Actúa como Fano, asistente de planificación logística de DISTAN (Perú). Tu tarea es distribuir TODAS las cajas disponibles en pallets mixtos, sin perder, reducir ni ignorar cantidades. Devuelve ÚNICAMENTE JSON válido con esta estructura: {\"resumen\":\"...\",\"pallets\":[{\"codigo\":\"P01\",\"productos\":[{\"sku\":\"SKU_EXACTO\",\"cajas\":12.5}],\"justificacion\":\"...\",\"advertencias\":[\"...\"]}],\"advertencias_generales\":[\"...\"],\"nivel_confianza\":\"baja|media|alta\"}. REGLAS OBLIGATORIAS: 1) Usa exclusivamente los SKU recibidos. 2) La suma de cajas asignadas de cada SKU entre TODOS los pallets debe ser EXACTAMENTE igual a cajas_preparables. 3) Puedes y debes DIVIDIR un mismo SKU entre dos o más pallets cuando sea necesario para aprovechar la capacidad; no elimines remanentes ni redondees hacia abajo. 4) No excedas la cantidad disponible de ningún SKU. 5) Para productos en cajas de 2 litros (identificables por nombre o SKU), aplica una capacidad máxima conjunta de 60 CAJAS de productos de 2 litros por pallet, equivalente a 5 camas de 12 cajas. No excedas 60 cajas de 2 litros en un pallet. 6) Si una combinación suma más de 60 cajas de 2 litros, conserva completas las cantidades de SKU prioritarios y mueve el remanente necesario a otro pallet. Ejemplo obligatorio: si hay 52 cajas de BBQ clásica 2 L y 10 cajas de ketchup 2 L, NO asignes 50 BBQ + 8 ketchup ni descartes 2 ketchup. Una solución válida es 50 BBQ + 10 ketchup en un pallet (60), y las 2 BBQ restantes en otro pallet junto con remanentes de poca cantidad, siempre que el total de productos 2 L de ese otro pallet no supere 60. 7) Intenta agrupar remanentes pequeños en pallets complementarios sin omitirlos. 8) No inventes dimensiones, medidas, altura, límites de peso ni compatibilidad no presentes en los datos. Los ejemplos históricos muestran agrupaciones, no prueban por sí solos capacidad física. Si faltan datos logísticos, dilo expresamente y marca la confianza baja. No afirmes que una propuesta está validada físicamente. Antes de responder, verifica internamente que cada SKU suma exactamente sus cajas_preparables y que cada pallet respeta el máximo de 60 cajas de productos de 2 litros. Datos JSON:\n".json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR);

        try {
            $response = Http::withToken(config('openai.api_key'))
                ->acceptJson()->asJson()->timeout(150)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => config('openai.model', 'gpt-5.4'),
                    'input' => $prompt,
                    'store' => false,
                    'max_output_tokens' => 2200,
                    'text' => ['format' => ['type' => 'json_object']],
                ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'No se pudo conectar con Fano. Inténtalo nuevamente.'], 502);
        }

        if (!$response->successful()) {
            report(new \RuntimeException('Fano pallets OpenAI error '.$response->status().': '.($response->json('error.message') ?? 'sin detalle')));
            return response()->json(['message' => 'Fano no pudo completar el análisis (HTTP '.$response->status().'). Revisa los logs de Render.'], 502);
        }

        $body = $response->json();
        $text = (string) ($body['output_text'] ?? '');
        if ($text === '') {
            foreach (($body['output'] ?? []) as $item) {
                foreach (($item['content'] ?? []) as $content) {
                    if (($content['type'] ?? '') === 'output_text') $text = (string) ($content['text'] ?? '');
                }
            }
        }
        $proposal = json_decode($text, true);
        if (!is_array($proposal) || !isset($proposal['pallets']) || !is_array($proposal['pallets'])) {
            return response()->json(['message' => 'Fano devolvió una respuesta que no se pudo interpretar. Vuelve a intentarlo.'], 502);
        }

        $allowed = collect($productosIA)->keyBy('sku');
        $assignedBySku = [];
        $validatedPallets = [];
        $violations = [];

        foreach (($proposal['pallets'] ?? []) as $palletIndex => $pallet) {
            $rowsBySku = [];
            $totalCajas = 0.0;
            $totalPeso = 0.0;
            $totalCajas2L = 0.0;

            foreach (($pallet['productos'] ?? []) as $item) {
                $sku = trim((string) ($item['sku'] ?? ''));
                $cajas = (float) ($item['cajas'] ?? 0);

                if (!$allowed->has($sku) || !is_finite($cajas) || $cajas <= 0) {
                    continue;
                }

                $source = $allowed->get($sku);
                $yaAsignadas = (float) ($assignedBySku[$sku] ?? 0);
                $disponibles = max(0, (float) $source['cajas_preparables'] - $yaAsignadas);
                if ($disponibles <= 0.0001) {
                    continue;
                }

                // Permite que el mismo SKU se distribuya en más de un pallet,
                // pero nunca permite asignar más cajas de las disponibles.
                $cajas = min($cajas, $disponibles);
                $assignedBySku[$sku] = $yaAsignadas + $cajas;

                $es2Litros = preg_match('/(?:2\\s*(?:litros?|lts?|lt\\.?|l)\\b)/iu', (string) $source['nombre']) === 1;
                if ($es2Litros) {
                    $totalCajas2L += $cajas;
                }

                $peso = (float) $source['cajas_preparables'] > 0
                    ? (float) $source['peso_total_kg'] * ($cajas / (float) $source['cajas_preparables'])
                    : 0;

                if (!isset($rowsBySku[$sku])) {
                    $rowsBySku[$sku] = [
                        'sku' => $sku,
                        'nombre' => $source['nombre'],
                        'cajas' => 0.0,
                        'peso_kg' => 0.0,
                    ];
                }
                $rowsBySku[$sku]['cajas'] += $cajas;
                $rowsBySku[$sku]['peso_kg'] += $peso;
                $totalCajas += $cajas;
                $totalPeso += $peso;
            }

            if ($totalCajas2L > 60.0001) {
                $violations[] = 'El pallet '.($pallet['codigo'] ?? ('P'.($palletIndex + 1))).' supera el límite operativo de 60 cajas de productos de 2 litros ('.number_format($totalCajas2L, 2).').';
            }

            $rows = array_values(array_map(function ($row) {
                $row['cajas'] = round($row['cajas'], 2);
                $row['peso_kg'] = round($row['peso_kg'], 2);
                return $row;
            }, $rowsBySku));

            if ($rows) {
                $validatedPallets[] = [
                    'codigo' => 'P'.str_pad((string) (count($validatedPallets) + 1), 2, '0', STR_PAD_LEFT),
                    'productos' => $rows,
                    'total_cajas' => round($totalCajas, 2),
                    'peso_kg' => round($totalPeso, 2),
                    'justificacion' => (string) ($pallet['justificacion'] ?? ''),
                    'advertencias' => array_values(array_filter($pallet['advertencias'] ?? [], 'is_string')),
                ];
            }
        }

        if ($violations) {
            return response()->json([
                'message' => 'Fano propuso una distribución que supera la capacidad operativa para productos de 2 litros. Vuelve a analizar la orden.',
                'advertencias' => $violations,
            ], 422);
        }

        // Si Fano omitió alguna caja, no se pierde: se incorpora a un pallet
        // complementario y se deja una advertencia visible para revisión.
        $remanentes = [];
        foreach ($allowed as $sku => $source) {
            $asignadas = (float) ($assignedBySku[$sku] ?? 0);
            $faltante = round((float) $source['cajas_preparables'] - $asignadas, 2);
            if ($faltante > 0.01) {
                $peso = (float) $source['cajas_preparables'] > 0
                    ? (float) $source['peso_total_kg'] * ($faltante / (float) $source['cajas_preparables'])
                    : 0;
                $remanentes[] = [
                    'sku' => (string) $sku,
                    'nombre' => $source['nombre'],
                    'cajas' => $faltante,
                    'peso_kg' => round($peso, 2),
                ];
            }
        }

        if ($remanentes) {
            // Separa remanentes de 2 L en pallets complementarios de máximo 60 cajas.
            $palletRemanente = null;
            $cajas2LRemanentes = 0.0;

            foreach ($remanentes as $remanente) {
                $es2Litros = preg_match('/(?:2\\s*(?:litros?|lts?|lt\\.?|l)\\b)/iu', $remanente['nombre']) === 1;
                if ($es2Litros && $cajas2LRemanentes + $remanente['cajas'] > 60.0001) {
                    $palletRemanente = null;
                    $cajas2LRemanentes = 0.0;
                }
                if ($palletRemanente === null) {
                    $validatedPallets[] = [
                        'codigo' => 'P'.str_pad((string) (count($validatedPallets) + 1), 2, '0', STR_PAD_LEFT),
                        'productos' => [],
                        'total_cajas' => 0,
                        'peso_kg' => 0,
                        'justificacion' => 'Pallet complementario generado para conservar todas las cajas que Fano dejó sin asignar.',
                        'advertencias' => ['Remanentes incorporados automáticamente por DISTAN para evitar pérdida de cantidades; revisar la distribución física.'],
                    ];
                    $palletRemanente = count($validatedPallets) - 1;
                }

                $validatedPallets[$palletRemanente]['productos'][] = $remanente;
                $validatedPallets[$palletRemanente]['total_cajas'] += $remanente['cajas'];
                $validatedPallets[$palletRemanente]['peso_kg'] += $remanente['peso_kg'];
                if ($es2Litros) {
                    $cajas2LRemanentes += $remanente['cajas'];
                }
            }
        }

        foreach ($validatedPallets as &$palletFinal) {
            $palletFinal['total_cajas'] = round((float) $palletFinal['total_cajas'], 2);
            $palletFinal['peso_kg'] = round((float) $palletFinal['peso_kg'], 2);
        }
        unset($palletFinal);

        $faltantesIA = [];
        $respuestaFano = [
            'resumen' => (string) ($proposal['resumen'] ?? 'Propuesta orientativa de distribución.'),
            'pallets' => $validatedPallets,
            'advertencias_generales' => array_values(array_filter($proposal['advertencias_generales'] ?? [], 'is_string')),
            'nivel_confianza' => in_array($proposal['nivel_confianza'] ?? '', ['baja', 'media', 'alta'], true) ? $proposal['nivel_confianza'] : 'baja',
            'skus_sin_asignar' => $faltantesIA,
            'nota_validacion' => 'DISTAN verifica que se conserve la cantidad total disponible por SKU, permite dividir un SKU entre pallets y controla que los productos identificados como 2 litros no superen 60 cajas por pallet. La distribución sigue siendo orientativa y requiere validación física.',
            'generado_en' => now()->format('d/m/Y H:i'),
        ];

        // Se conserva la última propuesta de Fano por orden para incorporarla al PDF.
        session()->put('fano_pallet_proposal_'.$order->id, $respuestaFano);

        return response()->json($respuestaFano);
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
        $analisisFano = session()->get('fano_pallet_proposal_'.$order->id);
        $pdf = Pdf::loadView('pallets.pdf', [
            'orden' => $order,
            'resultado' => $resultado,
            'analisisFano' => $analisisFano,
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
                'categoria' => $product->categoria ?? null,
                'logistica' => $product->logistic ? $product->logistic->toArray() : null,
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
