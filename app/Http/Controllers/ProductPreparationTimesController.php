<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;

class ProductPreparationTimesController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            Schema::hasTable('preparation_sessions')
                && Schema::hasTable('preparation_session_pauses')
                && Schema::hasTable('mobile_order_preparation_logs')
                && Schema::hasColumn('mobile_order_preparation_logs', 'preparation_session_id'),
            500,
            'Falta la asociación de cantidades con sesiones. Ejecuta el SQL de vinculación de cantidades y cronómetros.'
        );

        abort_unless(
            Schema::hasTable('product_preparation_time_standards')
                && Schema::hasColumn('product_preparation_time_standards', 'standard_seconds_per_unit'),
            500,
            'Falta la columna standard_seconds_per_unit. Ejecuta el SQL de actualización de estándares por unidad.'
        );

        $tipos = ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO', 'MUESTRA'];
        $desde = $request->date('desde');
        $hasta = $request->date('hasta');

        // Tiempo efectivo por sesión: duración total menos todas las pausas.
        $pauseTotals = DB::table('preparation_session_pauses')
            ->select('preparation_session_id')
            ->selectRaw('SUM(EXTRACT(EPOCH FROM (COALESCE(ended_at, NOW()) - started_at))) AS paused_seconds')
            ->groupBy('preparation_session_id');

        // Solo las cantidades vinculadas a una sesión concreta del mismo operario.
        // Los logs históricos con preparation_session_id NULL no se atribuyen.
        $quantityBySession = DB::table('mobile_order_preparation_logs')
            ->select('preparation_session_id')
            ->selectRaw('SUM(quantity)::numeric AS units')
            ->whereNotNull('preparation_session_id')
            ->groupBy('preparation_session_id');

        $sessions = DB::table('preparation_sessions as ps')
            ->joinSub($quantityBySession, 'ql', fn ($join) => $join->on('ql.preparation_session_id', '=', 'ps.id'))
            ->join('order_details as od', 'od.id', '=', 'ps.order_detail_id')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'ps.user_id')
            ->leftJoinSub($pauseTotals, 'pt', fn ($join) => $join->on('pt.preparation_session_id', '=', 'ps.id'))
            ->whereNotNull('ps.finished_at')
            ->where('o.tipo_orden', '!=', 'EXPORTACION')
            ->where(function ($q) {
                $q->where('od.preparado', true)
                    ->orWhereRaw('COALESCE(od.cantidad_preparada, 0) >= COALESCE(od.cantidad_solicitada, 0) AND COALESCE(od.cantidad_solicitada, 0) > 0');
            })
            ->where('ql.units', '>', 0)
            ->when($request->filled('tipo_orden') && in_array($request->tipo_orden, $tipos, true), fn ($q) => $q->where('o.tipo_orden', $request->tipo_orden))
            ->when($desde, fn ($q) => $q->whereDate('ps.finished_at', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('ps.finished_at', '<=', $hasta))
            ->select([
                'ps.id as session_id', 'ps.order_detail_id', 'ps.user_id',
                'ps.started_at', 'ps.finished_at', 'ql.units',
                'p.id as product_id', 'p.nombre as producto', 'p.sku',
                'o.id as order_id', 'o.numero_orden', 'o.tipo_orden',
                'u.name as operario',
            ])
            ->selectRaw('GREATEST(0, EXTRACT(EPOCH FROM (ps.finished_at - ps.started_at)) - COALESCE(pt.paused_seconds, 0))::numeric AS effective_seconds')
            ->orderBy('ps.finished_at')
            ->get()
            ->map(function ($row) {
                $row->units = (float) $row->units;
                $row->effective_seconds = (float) $row->effective_seconds;
                $row->seconds_per_unit = $row->units > 0 ? $row->effective_seconds / $row->units : null;
                return $row;
            })
            ->filter(fn ($row) => $row->effective_seconds > 0 && $row->units > 0)
            ->values();

        // Consolidado individual: cada operario conserva su propio tiempo y unidades.
        $operatorDetails = $sessions
            ->groupBy(fn ($s) => $s->user_id . '|' . $s->product_id)
            ->map(function ($group) {
                $first = $group->first();
                $seconds = (float) $group->sum('effective_seconds');
                $units = (float) $group->sum('units');
                return (object) [
                    'user_id' => $first->user_id,
                    'operario' => $first->operario ?: 'Usuario sin nombre',
                    'product_id' => (int) $first->product_id,
                    'producto' => $first->producto,
                    'sku' => $first->sku,
                    'effective_seconds' => $seconds,
                    'units' => $units,
                    'seconds_per_unit' => $units > 0 ? $seconds / $units : null,
                    'sessions' => $group->count(),
                    'lines' => $group->pluck('order_detail_id')->unique()->count(),
                    'orders' => $group->pluck('order_id')->unique()->count(),
                    'last_finished_at' => $group->max('finished_at'),
                ];
            })
            ->values();

        // El estándar de producto usa el total de segundos-persona / total de unidades,
        // ponderado correctamente. Los estándares MANUAL nunca se reemplazan.
        $productTotals = $sessions->groupBy('product_id');
        $productIds = $productTotals->keys()->all();

        foreach ($productTotals as $productId => $group) {
            $units = (float) $group->sum('units');
            $seconds = (float) $group->sum('effective_seconds');
            if ($units <= 0 || $seconds <= 0) {
                continue;
            }

            $standard = DB::table('product_preparation_time_standards')->where('product_id', $productId)->first();
            if (!$standard) {
                DB::table('product_preparation_time_standards')->insert([
                    'product_id' => $productId,
                    'standard_seconds' => max(1, (int) round($seconds / $units)),
                    'standard_seconds_per_unit' => round($seconds / $units, 3),
                    'source' => 'AUTO',
                    'updated_by' => null,
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);
            } elseif ($standard->source !== 'MANUAL') {
                DB::table('product_preparation_time_standards')->where('product_id', $productId)->update([
                    'standard_seconds' => max(1, (int) round($seconds / $units)),
                    'standard_seconds_per_unit' => round($seconds / $units, 3),
                    'source' => 'AUTO',
                    'updated_at' => now('UTC'),
                ]);
            }
        }

        $standards = DB::table('product_preparation_time_standards')
            ->whereIn('product_id', $productIds)
            ->get()->keyBy('product_id');

        $rows = $productTotals->map(function ($group, $productId) use ($standards) {
            $first = $group->first();
            $units = (float) $group->sum('units');
            $seconds = (float) $group->sum('effective_seconds');
            $weightedAverage = $units > 0 ? $seconds / $units : null;
            $latest = $group->sortByDesc('finished_at')->first();
            $latestRate = $latest->seconds_per_unit;
            $standard = $standards->get($productId);
            $standardRate = $standard ? (float) $standard->standard_seconds_per_unit : null;
            $variation = ($standardRate && $standardRate > 0)
                ? (($latestRate - $standardRate) / $standardRate) * 100
                : null;

            if ($variation === null) {
                $signal = 'SIN ESTÁNDAR';
                $message = 'Se necesita una medición individual válida.';
            } elseif (abs($variation) < 10) {
                $signal = 'NORMAL';
                $message = 'Dentro del rango esperado.';
            } elseif ($variation > 0) {
                $signal = 'REVISAR ARMADO';
                $message = 'El último registro tardó más por unidad que el estándar.';
            } else {
                $signal = 'VALIDAR REGISTRO';
                $message = 'El último registro bajó considerablemente; confirma el cronómetro y la cantidad.';
            }

            return (object) [
                'product_id' => (int) $productId,
                'producto' => $first->producto,
                'sku' => $first->sku,
                'standard_seconds_per_unit' => $standardRate,
                'latest_seconds_per_unit' => $latestRate,
                'average_seconds_per_unit' => $weightedAverage,
                'variation' => $variation,
                'signal' => $signal,
                'message' => $message,
                'sessions' => $group->count(),
                'units' => $units,
                'source' => $standard->source ?? null,
                'updated_at' => $latest->finished_at,
            ];
        })->sortByDesc(fn ($row) => abs($row->variation ?? 0))->values();

        $operators = $operatorDetails->map(fn ($row) => (object) ['user_id' => $row->user_id, 'operario' => $row->operario])->unique('user_id')->sortBy('operario')->values();
        if ($request->filled('operario')) {
            $operatorDetails = $operatorDetails->filter(fn ($row) => (string) $row->user_id === (string) $request->operario)->values();
        }
        if ($request->filled('producto')) {
            $needle = mb_strtolower(trim($request->producto));
            $operatorDetails = $operatorDetails->filter(fn ($row) => str_contains(mb_strtolower($row->producto . ' ' . $row->sku), $needle))->values();
        }

        $fastest = $operatorDetails->sortBy('seconds_per_unit')->first();
        $slowest = $operatorDetails->sortByDesc('seconds_per_unit')->first();
        $summary = [
            'products' => $rows->count(),
            'operators' => $operatorDetails->pluck('user_id')->unique()->count(),
            'review' => $rows->where('signal', 'REVISAR ARMADO')->count(),
            'validate' => $rows->where('signal', 'VALIDAR REGISTRO')->count(),
            'normal' => $rows->where('signal', 'NORMAL')->count(),
            'units' => $operatorDetails->sum('units'),
        ];

        return view('orders.preparation.product-times', compact(
            'rows', 'summary', 'tipos', 'operatorDetails', 'operators', 'fastest', 'slowest'
        ));
    }

    public function operatorReport(Request $request, int $user)
    {
        abort_unless(
            Schema::hasTable('preparation_sessions')
                && Schema::hasTable('preparation_session_pauses')
                && Schema::hasTable('mobile_order_preparation_logs')
                && Schema::hasColumn('mobile_order_preparation_logs', 'preparation_session_id'),
            500,
            'Falta la asociación de cantidades con sesiones.'
        );

        $pauseTotals = DB::table('preparation_session_pauses')
            ->select('preparation_session_id')
            ->selectRaw('SUM(EXTRACT(EPOCH FROM (COALESCE(ended_at, NOW()) - started_at))) AS paused_seconds')
            ->groupBy('preparation_session_id');

        $quantityBySession = DB::table('mobile_order_preparation_logs')
            ->select('preparation_session_id')
            ->selectRaw('SUM(quantity)::numeric AS units')
            ->whereNotNull('preparation_session_id')
            ->groupBy('preparation_session_id');

        $query = DB::table('preparation_sessions as ps')
            ->joinSub($quantityBySession, 'ql', fn ($join) => $join->on('ql.preparation_session_id', '=', 'ps.id'))
            ->join('order_details as od', 'od.id', '=', 'ps.order_detail_id')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'ps.user_id')
            ->leftJoinSub($pauseTotals, 'pt', fn ($join) => $join->on('pt.preparation_session_id', '=', 'ps.id'))
            ->where('ps.user_id', $user)
            ->whereNotNull('ps.finished_at')
            ->where('o.tipo_orden', '!=', 'EXPORTACION')
            ->where(function ($q) {
                $q->where('od.preparado', true)
                    ->orWhereRaw('COALESCE(od.cantidad_preparada, 0) >= COALESCE(od.cantidad_solicitada, 0) AND COALESCE(od.cantidad_solicitada, 0) > 0');
            })
            ->where('ql.units', '>', 0)
            ->when($request->filled('tipo_orden'), fn ($q) => $q->where('o.tipo_orden', $request->tipo_orden))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('ps.finished_at', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('ps.finished_at', '<=', $request->hasta))
            ->when($request->filled('producto'), function ($q) use ($request) {
                $needle = '%' . trim($request->producto) . '%';
                $q->where(function ($sub) use ($needle) {
                    $sub->where('p.nombre', 'ilike', $needle)->orWhere('p.sku', 'ilike', $needle);
                });
            });

        $userColumns = ['u.name as operator_name'];
        $usernameColumn = null;
        foreach (['username', 'usuario', 'user_name', 'login'] as $candidate) {
            if (Schema::hasColumn('users', $candidate)) {
                $usernameColumn = $candidate;
                break;
            }
        }
        if ($usernameColumn) {
            $userColumns[] = 'u.' . $usernameColumn . ' as operator_username';
        }

        $sessions = $query
            ->select(array_merge([
                'ps.id as session_id', 'ps.order_detail_id', 'ps.started_at', 'ps.finished_at',
                'ql.units', 'p.nombre as producto', 'p.sku', 'o.id as order_id',
                'o.numero_orden', 'o.tipo_orden', 'o.fecha_pedido',
            ], $userColumns))
            ->selectRaw('GREATEST(0, EXTRACT(EPOCH FROM (ps.finished_at - ps.started_at)) - COALESCE(pt.paused_seconds, 0))::numeric AS effective_seconds')
            ->orderBy('o.fecha_pedido')->orderBy('o.numero_orden')->orderBy('p.nombre')
            ->get();

        abort_if($sessions->isEmpty(), 404, 'Este operario no tiene sesiones finalizadas con cantidades atribuibles para los filtros seleccionados.');

        $operatorName = $sessions->first()->operator_name ?: 'Operario';
        $operatorUsername = $sessions->first()->operator_username ?? null;
        if (!$operatorUsername) {
            $operatorUsername = DB::table('users')->where('id', $user)->value('email') ?: 'ID ' . $user;
        }

        $productSummary = $sessions->groupBy('sku')->map(function ($group) {
            $units = (float) $group->sum('units');
            $seconds = (float) $group->sum('effective_seconds');
            $first = $group->first();
            return (object) [
                'producto' => $first->producto,
                'sku' => $first->sku,
                'units' => $units,
                'seconds' => $seconds,
                'seconds_per_unit' => $units > 0 ? $seconds / $units : 0,
                'sessions' => $group->count(),
                'orders' => $group->pluck('order_id')->unique()->count(),
            ];
        })->sortBy('producto')->values();

        $orderSummary = $sessions->groupBy('order_id')->map(function ($group) {
            $first = $group->first();
            return (object) [
                'numero_orden' => $first->numero_orden ?: ('Pedido #' . $first->order_id),
                'tipo_orden' => $first->tipo_orden,
                'fecha_pedido' => $first->fecha_pedido,
                'products' => $group->pluck('sku')->unique()->count(),
                'units' => (float) $group->sum('units'),
                'seconds' => (float) $group->sum('effective_seconds'),
            ];
        })->values();

        $totalUnits = (float) $sessions->sum('units');
        $totalSeconds = (float) $sessions->sum('effective_seconds');
        $summary = [
            'orders' => $orderSummary->count(),
            'products' => $productSummary->count(),
            'sessions' => $sessions->count(),
            'units' => $totalUnits,
            'seconds' => $totalSeconds,
            'seconds_per_unit' => $totalUnits > 0 ? $totalSeconds / $totalUnits : 0,
        ];

        $pdf = Pdf::loadView('orders.preparation.operator-report-pdf', compact(
            'operatorName', 'operatorUsername', 'productSummary', 'orderSummary', 'summary', 'request'
        ))->setPaper('a4', 'portrait');

        return $pdf->stream('Reporte_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $operatorName) . '.pdf');
    }

    public function updateStandard(Request $request, int $product)
    {
        $data = $request->validate([
            'standard_seconds_per_unit' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ]);

        $secondsPerUnit = round((float) $data['standard_seconds_per_unit'], 3);
        DB::table('product_preparation_time_standards')->updateOrInsert(
            ['product_id' => $product],
            [
                'standard_seconds' => max(1, (int) round($secondsPerUnit)),
                'standard_seconds_per_unit' => $secondsPerUnit,
                'source' => 'MANUAL',
                'updated_by' => auth()->id(),
                'updated_at' => now('UTC'),
                'created_at' => now('UTC'),
            ]
        );

        return redirect()->route('preparation.monitor.product-times', $request->only('tipo_orden', 'desde', 'hasta', 'operario', 'producto'))
            ->with('success', 'Tiempo estándar por unidad actualizado manualmente.');
    }
}
