<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProductPreparationTimesController extends Controller
{
    /**
     * Comparativo de tiempos por producto.
     * Cada medición de una línea es el promedio de las sesiones individuales
     * de esa línea (segundos efectivos, descontando pausas). Así, dos personas
     * trabajando simultáneamente no duplican artificialmente la duración.
     */
    public function index(Request $request)
    {
        abort_unless(Schema::hasTable('preparation_sessions') && Schema::hasTable('preparation_session_pauses'), 500,
            'No se encontraron las tablas de cronómetros. Verifica la instalación de preparation_sessions y preparation_session_pauses.');

        $tipos = ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO', 'MUESTRA'];
        $desde = $request->date('desde');
        $hasta = $request->date('hasta');

        $pauseTotals = DB::table('preparation_session_pauses')
            ->select('preparation_session_id')
            ->selectRaw('SUM(EXTRACT(EPOCH FROM (COALESCE(ended_at, NOW()) - started_at))) AS paused_seconds')
            ->groupBy('preparation_session_id');

        $sessions = DB::table('preparation_sessions as ps')
            ->join('order_details as od', 'od.id', '=', 'ps.order_detail_id')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->leftJoinSub($pauseTotals, 'pt', fn ($join) => $join->on('pt.preparation_session_id', '=', 'ps.id'))
            ->whereNotNull('ps.finished_at')
            ->where('o.tipo_orden', '!=', 'EXPORTACION')
            ->where(function ($q) {
                $q->where('od.preparado', true)
                  ->orWhereRaw('COALESCE(od.cantidad_preparada, 0) >= COALESCE(od.cantidad_solicitada, 0) AND COALESCE(od.cantidad_solicitada, 0) > 0');
            })
            ->when($request->filled('tipo_orden') && in_array($request->tipo_orden, $tipos, true), fn ($q) => $q->where('o.tipo_orden', $request->tipo_orden))
            ->when($desde, fn ($q) => $q->whereDate('ps.finished_at', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('ps.finished_at', '<=', $hasta))
            ->select([
                'ps.id', 'ps.order_detail_id', 'ps.started_at', 'ps.finished_at',
                'p.id as product_id', 'p.nombre as producto', 'p.sku',
            ])
            ->selectRaw('GREATEST(0, EXTRACT(EPOCH FROM (ps.finished_at - ps.started_at)) - COALESCE(pt.paused_seconds, 0))::bigint AS effective_seconds')
            ->orderBy('ps.finished_at')
            ->get();

        // Una línea puede tener varias sesiones simultáneas. Promediamos el
        // tiempo efectivo de sus colaboradores para obtener una duración de línea.
        $lineMeasurements = $sessions->groupBy('order_detail_id')->map(function ($rows) {
            $first = $rows->first();
            return (object) [
                'product_id' => (int) $first->product_id,
                'producto' => $first->producto,
                'sku' => $first->sku,
                'seconds' => (int) round($rows->avg('effective_seconds')),
                'finished_at' => $rows->max('finished_at'),
            ];
        })->filter(fn ($row) => $row->seconds > 0)->values();

        $byProduct = $lineMeasurements->groupBy('product_id');
        $productIds = $byProduct->keys()->all();
        $standards = DB::table('product_preparation_time_standards')
            ->whereIn('product_id', $productIds)
            ->get()->keyBy('product_id');

        // El estándar automático se calcula una sola vez al aparecer el primer
        // histórico disponible. Después queda fijo hasta un ajuste manual.
        foreach ($byProduct as $productId => $measurements) {
            if (!$standards->has($productId)) {
                $average = (int) round($measurements->avg('seconds'));
                DB::table('product_preparation_time_standards')->insertOrIgnore([
                    'product_id' => $productId,
                    'standard_seconds' => max(1, $average),
                    'source' => 'AUTO',
                    'updated_by' => null,
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);
            }
        }

        $standards = DB::table('product_preparation_time_standards')
            ->whereIn('product_id', $productIds)
            ->get()->keyBy('product_id');

        $rows = $byProduct->map(function ($measurements, $productId) use ($standards) {
            $latest = $measurements->sortByDesc('finished_at')->first();
            $average = (int) round($measurements->avg('seconds'));
            $standard = $standards->get($productId);
            $standardSeconds = $standard ? (int) $standard->standard_seconds : null;
            $variation = ($standardSeconds && $standardSeconds > 0)
                ? (($latest->seconds - $standardSeconds) / $standardSeconds) * 100
                : null;
            $absoluteVariation = $variation === null ? null : abs($variation);

            if ($variation === null) {
                $signal = 'SIN ESTÁNDAR';
                $message = 'Se necesita un registro válido para establecer referencia.';
            } elseif ($absoluteVariation < 10) {
                $signal = 'NORMAL';
                $message = 'Dentro del rango esperado.';
            } elseif ($variation > 0) {
                $signal = 'REVISAR ARMADO';
                $message = 'Está tomando más tiempo de lo normal.';
            } else {
                $signal = 'VALIDAR REGISTRO';
                $message = 'El tiempo bajó considerablemente; confirma que el cronómetro se registró bien.';
            }

            return (object) [
                'product_id' => (int) $productId,
                'producto' => $latest->producto,
                'sku' => $latest->sku,
                'standard_seconds' => $standardSeconds,
                'latest_seconds' => (int) $latest->seconds,
                'average_seconds' => $average,
                'variation' => $variation,
                'signal' => $signal,
                'message' => $message,
                'records' => $measurements->count(),
                'source' => $standard->source ?? null,
                'updated_at' => $latest->finished_at,
            ];
        })->sortByDesc(fn ($row) => abs($row->variation ?? 0))->values();

        $summary = [
            'products' => $rows->count(),
            'review' => $rows->where('signal', 'REVISAR ARMADO')->count(),
            'validate' => $rows->where('signal', 'VALIDAR REGISTRO')->count(),
            'normal' => $rows->where('signal', 'NORMAL')->count(),
        ];

        return view('orders.preparation.product-times', compact('rows', 'summary', 'tipos'));
    }

    public function updateStandard(Request $request, int $product)
    {
        $data = $request->validate([
            'standard_minutes' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'standard_seconds_extra' => ['nullable', 'integer', 'min:0', 'max:59'],
        ]);

        $seconds = (int) round(((float) $data['standard_minutes'] * 60) + (int) ($data['standard_seconds_extra'] ?? 0));
        abort_if($seconds <= 0, 422, 'El tiempo estándar debe ser mayor que cero.');

        DB::table('product_preparation_time_standards')->updateOrInsert(
            ['product_id' => $product],
            [
                'standard_seconds' => $seconds,
                'source' => 'MANUAL',
                'updated_by' => auth()->id(),
                'updated_at' => now('UTC'),
                'created_at' => now('UTC'),
            ]
        );

        return redirect()->route('preparation.monitor.product-times', $request->only('tipo_orden', 'desde', 'hasta'))
            ->with('success', 'Tiempo estándar actualizado manualmente.');
    }
}
