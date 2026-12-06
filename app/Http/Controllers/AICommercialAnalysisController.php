<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AICommercialAnalysisController extends Controller
{
    public function analyze(Request $request)
    {
        abort_unless(in_array(auth()->user()->role ?? '', ['admin', 'gerencia'], true), 403);

        $data = $request->validate([
            'mode' => ['required', 'in:producto,categoria'],
            'target' => ['required', 'string', 'max:160'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'tipo_cliente' => ['nullable', 'in:MAYORISTA,MINORISTA,SUPERMERCADOS'],
        ]);

        if (!config('openai.api_key')) {
            return response()->json(['message' => 'No se encontró OPENAI_API_KEY en las variables de entorno de Render.'], 503);
        }

        $base = DB::table('orders as o')
            ->join('clients as c', 'c.id', '=', 'o.client_id')
            ->join('order_details as od', 'od.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->whereIn(DB::raw("UPPER(COALESCE(o.estado, ''))"), ['COMPLETO', 'INCOMPLETO', 'PARCIAL'])
            ->whereRaw("UPPER(COALESCE(o.tipo_orden, '')) <> 'EXPORTACION'")
            ->whereRaw("COALESCE(c.razon_social, '') NOT ILIKE '%export%'")
            ->whereRaw("COALESCE(c.nombre_comercial, '') NOT ILIKE '%export%'")
            ->when($data['desde'] ?? null, fn ($q, $v) => $q->whereDate('o.fecha_pedido', '>=', $v))
            ->when($data['hasta'] ?? null, fn ($q, $v) => $q->whereDate('o.fecha_pedido', '<=', $v))
            ->when($data['tipo_cliente'] ?? null, fn ($q, $v) => $q->whereRaw('UPPER(COALESCE(c.tipo_cliente, \'\')) = ?', [$v]));

        if ($data['mode'] === 'producto') {
            $term = trim($data['target']);
            $matches = (clone $base)->where(function ($q) use ($term) {
                $q->where('p.nombre', 'ILIKE', '%'.$term.'%')->orWhere('p.sku', 'ILIKE', '%'.$term.'%');
            })->select('p.id', 'p.sku', 'p.nombre')->distinct()->limit(8)->get();

            if ($matches->isEmpty()) {
                throw ValidationException::withMessages(['target' => 'No se encontró ese producto en DISTAN con los filtros seleccionados.']);
            }
            if ($matches->count() > 1) {
                $choices = $matches->map(fn ($p) => trim(($p->sku ? $p->sku.' · ' : '').$p->nombre))->implode(' | ');
                throw ValidationException::withMessages(['target' => 'La búsqueda coincide con varios productos. Escribe un nombre o SKU más específico: '.$choices]);
            }
            $selected = $matches->first();
            $base->where('p.id', $selected->id);
            $targetLabel = trim(($selected->sku ? $selected->sku.' · ' : '').$selected->nombre);
        } else {
            $base->where('p.categoria', $data['target']);
            $targetLabel = $data['target'];
            if (!(clone $base)->exists()) {
                throw ValidationException::withMessages(['target' => 'No se encontraron movimientos para esa categoría y período.']);
            }
        }

        $totals = (clone $base)->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
            ->selectRaw('COUNT(DISTINCT c.id) AS clientes')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)) AS solicitadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)) AS despachadas')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)*COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)*COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->first();

        $sol = (float) ($totals->solicitadas ?? 0);
        $des = (float) ($totals->despachadas ?? 0);
        $venta = (float) ($totals->venta_solicitada ?? 0);
        $metrics = [
            'pedidos' => (int) ($totals->pedidos ?? 0),
            'clientes_compradores' => (int) ($totals->clientes ?? 0),
            'unidades_solicitadas' => round($sol, 2),
            'unidades_despachadas' => round($des, 2),
            'unidades_no_despachadas' => round((float) ($totals->faltantes ?? 0), 2),
            'cumplimiento_pct' => $sol > 0 ? round(($des / $sol) * 100, 2) : 0,
            'precio_unitario_promedio_ponderado_soles' => $sol > 0 ? round($venta / $sol, 2) : 0,
            'venta_solicitada_soles' => round($venta, 2),
            'venta_despachada_soles' => round((float) ($totals->venta_despachada ?? 0), 2),
            'valor_no_despachado_soles' => round((float) ($totals->valor_no_despachado ?? 0), 2),
        ];

        $byChannel = (clone $base)->selectRaw("COALESCE(NULLIF(UPPER(c.tipo_cliente), ''), 'SIN CLASIFICAR') AS canal")
            ->selectRaw('COUNT(DISTINCT c.id) AS clientes')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)) AS solicitadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)) AS despachadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->groupBy('canal')->orderByDesc('venta_solicitada')->get();

        $products = (clone $base)->select('p.sku', 'p.nombre', 'p.categoria')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)) AS solicitadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)) AS despachadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('CASE WHEN SUM(COALESCE(od.cantidad_solicitada,0)) > 0 THEN SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0))/SUM(COALESCE(od.cantidad_solicitada,0)) ELSE 0 END AS precio_promedio')
            ->groupBy('p.id', 'p.sku', 'p.nombre', 'p.categoria')->orderByDesc('venta_solicitada')->limit(12)->get();

        $topClients = (clone $base)->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS cliente")
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)) AS solicitadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->groupBy('c.id', 'c.nombre_comercial', 'c.razon_social')->orderByDesc('venta_solicitada')->limit(5)->get()
            ->values()->map(fn ($row, $i) => [
                'referencia' => 'Cliente '.($i + 1),
                'unidades_solicitadas' => round((float) $row->solicitadas, 2),
                'venta_solicitada_soles' => round((float) $row->venta_solicitada, 2),
                'participacion_venta_pct' => $venta > 0 ? round(((float) $row->venta_solicitada / $venta) * 100, 2) : 0,
            ]);

        $monthly = (clone $base)->selectRaw("TO_CHAR(DATE_TRUNC('month', o.fecha_pedido), 'YYYY-MM') AS mes")
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)) AS solicitadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)) AS despachadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->groupByRaw("DATE_TRUNC('month', o.fecha_pedido)")->orderByRaw("DATE_TRUNC('month', o.fecha_pedido)")->limit(18)->get();

        $internal = [
            'alcance' => [
                'tipo' => $data['mode'] === 'producto' ? 'Producto individual' : 'Categoría completa',
                'objetivo' => $targetLabel,
                'periodo_desde' => $data['desde'] ?? 'Sin fecha inicial',
                'periodo_hasta' => $data['hasta'] ?? 'Sin fecha final',
                'tipo_cliente' => $data['tipo_cliente'] ?? 'Todos los canales',
                'criterios' => 'Solo estados COMPLETO, INCOMPLETO y PARCIAL; se excluyen exportaciones. Datos de consulta, sin modificar registros.',
            ],
            'indicadores' => $metrics,
            'por_canal' => $byChannel,
            'productos' => $products,
            'principales_clientes' => $topClients,
            'evolucion_mensual' => $monthly,
            'nota' => 'El valor no despachado es demanda valorizada no atendida según las líneas de pedido; no equivale automáticamente a pérdida definitiva ni a utilidad perdida. No se dispone aquí de inversión publicitaria, exhibición, stock histórico ni causas operativas verificadas.',
        ];

        $prompt = "Actúa como analista senior de inteligencia comercial para una empresa peruana de alimentos. Elabora un informe ejecutivo breve, concreto y accionable. Investiga exclusivamente el mercado peruano mediante búsqueda web.\n\n".
            "COMPARACIÓN DE PRECIOS OBLIGATORIA: usa como referencia el precio unitario promedio ponderado de DISTAN incluido en los datos internos (es el precio de venta registrado en pedidos, NO lo llames costo de fabricación ni costo de compra). Busca precios al consumidor publicados por cadenas y comercios peruanos, priorizando Tottus, Plaza Vea, Metro, Wong, Vivanda, Makro y Vega; puedes incluir otras cadenas peruanas relevantes si encuentras evidencia verificable. Busca el mismo producto y marca primero; si no está disponible, busca equivalentes de otras marcas. No presentes como equivalentes productos con distinta presentación, gramaje, formulación o formato sin advertirlo.\n\n".
            "Para cada referencia de mercado informa: cadena/tienda, marca y producto, presentación exacta, precio publicado en S/, precio normal o promocional (identifica la promoción), precio normalizado por 100 g o 100 ml cuando corresponda, diferencia porcentual frente al precio unitario de DISTAN SOLO cuando la unidad de venta y presentación sean comparables, disponibilidad observada y enlace directo. Incluye fecha de consulta. Si el portal no publica precio o disponibilidad, escribe 'No publicado' o 'No verificable'; nunca inventes ni estimes. No confundas precio por unidad, por caja, por kilo ni por 100 g.\n\n".
            "REGLAS DE ANÁLISIS: separa DATO CONFIRMADO, HIPÓTESIS y RECOMENDACIÓN. No afirmes causalidad a partir de correlaciones. No atribuyas caídas a publicidad, precio, competencia o stock sin evidencia. Usa los indicadores internos calculados como cifras exactas; no los recalcules ni inventes datos. El valor no despachado no es automáticamente pérdida definitiva. Distingue claramente precio de venta DISTAN y precios publicados al consumidor en retail; no son necesariamente el mismo canal ni margen.\n\n".
            "ESTRUCTURA: 1) Diagnóstico ejecutivo (máximo 5 viñetas); 2) Benchmark de precios en el mercado peruano (tabla: cadena, producto, presentación, precio publicado, precio por 100 g/100 ml, diferencia vs. DISTAN si comparable, promoción/disponibilidad, enlace; fecha de consulta); 3) Hallazgos por canal; 4) Oportunidades y riesgos; 5) Tres recomendaciones priorizadas. En categorías, compara hasta 5 productos representativos con mayor venta solicitada y presenta una tabla compacta por producto. Añade fuentes citadas/enlaces visibles. Máximo aproximado 900 palabras.\n\n".
            "DATOS INTERNOS DE DISTAN (JSON; fuente de datos interna):\n".json_encode($internal, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR);

        try {
            $response = Http::withToken(config('openai.api_key'))
                ->acceptJson()->asJson()->timeout(150)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => config('openai.model', 'gpt-5.4'),
                    'tools' => [[ 'type' => 'web_search', 'search_context_size' => 'medium' ]],
                    'input' => $prompt,
                    'store' => false,
                    'max_output_tokens' => 2600,
                ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'No se pudo conectar con OpenAI. Revisa la conexión del servidor e inténtalo nuevamente.'], 502);
        }

        if (!$response->successful()) {
            $apiMessage = $response->json('error.message');
            report(new \RuntimeException('OpenAI API error '.$response->status().': '.($apiMessage ?: 'sin detalle')));
            return response()->json(['message' => 'OpenAI rechazó la solicitud (HTTP '.$response->status().'). Verifica el modelo habilitado, los permisos de la clave y el saldo de API.'], 502);
        }

        $body = $response->json();
        $reportText = (string) ($body['output_text'] ?? '');
        $citations = [];
        foreach (($body['output'] ?? []) as $item) {
            if (($item['type'] ?? '') !== 'message') continue;
            foreach (($item['content'] ?? []) as $content) {
                if (($content['type'] ?? '') === 'output_text' && $reportText === '') $reportText = (string) ($content['text'] ?? '');
                foreach (($content['annotations'] ?? []) as $annotation) {
                    if (($annotation['type'] ?? '') === 'url_citation' && !empty($annotation['url'])) {
                        $url = $annotation['url'];
                        $citations[$url] = ['title' => $annotation['title'] ?? $url, 'url' => $url];
                    }
                }
            }
        }

        if (trim($reportText) === '') {
            return response()->json(['message' => 'OpenAI respondió, pero no devolvió contenido de informe. Inténtalo nuevamente.'], 502);
        }

        return response()->json([
            'report' => $reportText,
            'sources' => array_values($citations),
            'target' => $targetLabel,
            'period' => trim(($data['desde'] ?? 'Inicio') . ' — ' . ($data['hasta'] ?? 'Actualidad')),
            'internal' => $internal,
            'mode' => $data['mode'],
        ]);
    }

    
/** Genera el PDF con el resultado ya mostrado; no vuelve a consultar OpenAI. */
public function downloadPdf(Request $request)
{
    abort_unless(
        in_array(auth()->user()->role ?? '', ['admin', 'gerencia'], true),
        403
    );

    try {
        $data = $request->validate([
            'report' => ['required', 'string', 'max:60000'],
            'target' => ['required', 'string', 'max:200'],
            'period' => ['nullable', 'string', 'max:100'],
            'mode' => ['nullable', 'in:producto,categoria'],
            'sources' => ['nullable', 'array', 'max:40'],
            'sources.*.title' => ['nullable', 'string', 'max:500'],
            'sources.*.url' => ['required', 'url', 'max:2000'],
            'internal' => ['nullable', 'array'],
        ]);

        $report = $data['report'];

        $prices = $this->extractMarketPrices($report);

        $reportHtml = \Illuminate\Support\Str::markdown($report, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $logoPath = public_path('icons/valle-fertil-logo-transparente.png');
        $fanoPath = public_path('images/fano-leyendo.png');

        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        $fano = is_file($fanoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($fanoPath))
            : null;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'commercial-intelligence.ai-report-pdf',
            [
                'target' => $data['target'],
                'period' => $data['period'] ?? 'Período no especificado',
                'reportHtml' => $reportHtml,
                'sources' => $data['sources'] ?? [],
                'internal' => $data['internal'] ?? [],
                'prices' => $prices,
                'logoData' => $logo,
                'fanoData' => $fano,
                'generatedAt' => now()
                    ->timezone(config('app.timezone', 'America/Lima'))
                    ->format('d/m/Y H:i'),
            ]
        )->setPaper('a4', 'portrait');

        $safeName = preg_replace(
            '/[^A-Za-z0-9_-]+/',
            '-',
            \Illuminate\Support\Str::ascii($data['target'])
        );

        return $pdf->download(
            'Fano-Informe-'.trim($safeName, '-').'-'.now()->format('Ymd-His').'.pdf'
        );

    } catch (\Throwable $e) {

        \Illuminate\Support\Facades\Log::error(
            'ERROR GENERANDO PDF DE FANO',
            [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'target' => $request->input('target'),
            ]
        );

        return response()->json([
            'message' => 'No se pudo generar el PDF. Se registró el error técnico en Render.'
        ], 500);
    }
}

    /** Extrae únicamente filas de benchmark que contienen un precio numérico publicado. */
    private function extractMarketPrices(string $markdown): array
    {
        $lines = preg_split('/\r?\n/', $markdown);
        $prices = [];
        $headers = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '|') === false) {
                $headers = null;
                continue;
            }
            $cells = array_map('trim', explode('|', trim($line, '|')));
            if (count($cells) < 3) continue;
            if (preg_match('/^:?-{3,}:?$/', str_replace(' ', '', $cells[0]))) continue;

            $joined = mb_strtolower(implode(' ', $cells));
            if (str_contains(mb_strtolower($line), 'cadena') || str_contains(mb_strtolower($line), 'tienda')) {
                $headers = array_map(fn ($v) => mb_strtolower($v), $cells);
                continue;
            }
            if (!$headers) continue;

            $priceIndex = null;
            foreach ($headers as $i => $header) {
                if (str_contains($header, 'precio publicado') || $header === 'precio' || str_contains($header, 'precio (s/')) {
                    $priceIndex = $i;
                    break;
                }
            }
            if ($priceIndex === null || !isset($cells[$priceIndex])) continue;
            if (!preg_match('/(?:S\/\s*)?([0-9]{1,5}(?:[,.][0-9]{1,2})?)/u', $cells[$priceIndex], $m)) continue;
            $value = (float) str_replace(',', '.', $m[1]);
            if ($value <= 0 || $value > 100000) continue;
            $label = $cells[0] ?? 'Tienda';
            $product = $cells[1] ?? '';
            if (str_contains(mb_strtolower($label), 'distan')) continue;
            $prices[] = [
                'label' => mb_substr($label, 0, 48),
                'product' => mb_substr($product, 0, 90),
                'price' => round($value, 2),
            ];
            if (count($prices) >= 10) break;
        }
        return $prices;
    }
}
