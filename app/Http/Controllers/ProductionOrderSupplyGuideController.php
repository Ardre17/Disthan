<?php

namespace App\Http\Controllers;

use App\Models\ProductionOrder;
use App\Models\ProductionOrderSupplyGuide;
use App\Models\ProductionOrderSupplyGuideItem;
use App\Models\ProductSupplyConfiguration;
use App\Models\Label;
use App\Models\Sticker;
use App\Models\Caja;
use App\Models\Precinto;
use App\Models\LabelMovement;
use App\Models\StickerMovement;
use App\Models\CajaMovement;
use App\Models\PrecintoMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\ValidationException;

class ProductionOrderSupplyGuideController extends Controller
{
    private const MATERIALS = [
        'LABEL' => [Label::class, LabelMovement::class, 'label_id'],
        'STICKER' => [Sticker::class, StickerMovement::class, 'sticker_id'],
        'CAJA' => [Caja::class, CajaMovement::class, 'caja_id'],
        'PRECINTO' => [Precinto::class, PrecintoMovement::class, 'precinto_id'],
    ];

    
public function index(Request $request)
{
    $status = strtoupper((string) $request->query('estado', 'TODAS'));
    $search = trim((string) $request->query('buscar', ''));

    $baseQuery = ProductionOrder::with(['product', 'supplyGuide'])
        ->where('status', 'FINALIZADA')
        ->whereNotNull('supplies_eligible_at');

    // Indicadores generales
    $totalOrders = (clone $baseQuery)->count();

    $pendingCount = (clone $baseQuery)
        ->whereDoesntHave('supplyGuide')
        ->count();

    $draftCount = (clone $baseQuery)
        ->whereHas('supplyGuide', fn ($q) => $q->where('estado', 'BORRADOR'))
        ->count();

    $confirmedCount = (clone $baseQuery)
        ->whereHas('supplyGuide', fn ($q) => $q->where('estado', 'CONFIRMADA'))
        ->count();

    $ordersQuery = clone $baseQuery;

    // Filtros
    if ($status === 'PENDIENTES') {
        $ordersQuery->whereDoesntHave('supplyGuide');
    } elseif ($status === 'BORRADOR') {
        $ordersQuery->whereHas('supplyGuide', fn ($q) => $q->where('estado', 'BORRADOR'));
    } elseif ($status === 'CONFIRMADA') {
        $ordersQuery->whereHas('supplyGuide', fn ($q) => $q->where('estado', 'CONFIRMADA'));
    } else {
        $status = 'TODAS';
    }

    // Búsqueda
    if ($search !== '') {
        $ordersQuery->where(function ($query) use ($search) {
            $query->where('number', 'ILIKE', '%' . $search . '%')
                ->orWhereHas('product', fn ($productQuery) =>
                    $productQuery->where('nombre', 'ILIKE', '%' . $search . '%')
                );
        });
    }

    $orders = $ordersQuery
        ->orderByDesc('supplies_eligible_at')
        ->paginate(15)
        ->withQueryString();

    return view('production_supply_guides.index', compact(
        'orders',
        'status',
        'search',
        'totalOrders',
        'pendingCount',
        'draftCount',
        'confirmedCount'
    ));
}

    public function createDraft(ProductionOrder $production_order)
    {
        $guide = DB::transaction(function () use ($production_order) {
            $order = ProductionOrder::whereKey($production_order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'FINALIZADA' || !$order->supplies_eligible_at) {
                throw ValidationException::withMessages(['order' => 'Esta OP no es elegible para una guía de suministros.']);
            }

            $existing = ProductionOrderSupplyGuide::where('production_order_id', $order->id)->first();
            if ($existing) return $existing;

            $configs = ProductSupplyConfiguration::where('product_id', $order->product_id)
                ->where('activo', true)->get();
            if ($configs->isEmpty()) {
                throw ValidationException::withMessages(['config' => 'El producto no tiene suministros configurados.']);
            }

            $guide = ProductionOrderSupplyGuide::create([
                'production_order_id' => $order->id,
                'estado' => 'BORRADOR',
                'cantidad_producida' => $order->produced_quantity,
                'created_by' => auth()->id(),
            ]);

            foreach ($configs as $config) {
                $type = strtoupper($config->tipo);
                if (!isset(self::MATERIALS[$type])) continue;
                [$model] = self::MATERIALS[$type];
                $material = $model::find($config->material_id);
                if (!$material) continue;
                $calculated = round((float) $order->produced_quantity * (float) $config->consumo_por_unidad, 2);
                $guide->items()->create([
                    'tipo' => $type,
                    'material_id' => $material->id,
                    'material_nombre' => $material->nombre,
                    'consumo_por_unidad' => $config->consumo_por_unidad,
                    'cantidad_calculada' => $calculated,
                    'cantidad_final' => $calculated,
                ]);
            }
            return $guide;
        });

        return redirect()->route('production-supply-guides.show', $guide);
    }

    public function show(ProductionOrderSupplyGuide $guide)
    {
        $guide->load(['productionOrder.product', 'items']);
        $stockByItem = [];
        foreach ($guide->items as $item) {
            [$model] = self::MATERIALS[$item->tipo];
            $material = $model::find($item->material_id);
            $stockByItem[$item->id] = $material ? (float) $material->stock_actual : null;
        }
        return view('production_supply_guides.show', compact('guide', 'stockByItem'));
    }

    public function updateDraft(Request $request, ProductionOrderSupplyGuide $guide)
    {
        abort_if($guide->estado !== 'BORRADOR', 409, 'La guía ya fue confirmada y no puede modificarse.');
        $data = $request->validate([
            'cantidades' => ['required', 'array'],
            'cantidades.*' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($guide, $data) {
            $locked = ProductionOrderSupplyGuide::whereKey($guide->id)->lockForUpdate()->firstOrFail();
            if ($locked->estado !== 'BORRADOR') throw ValidationException::withMessages(['guide' => 'La guía ya no está en borrador.']);
            foreach ($data['cantidades'] as $itemId => $quantity) {
                $item = $locked->items()->whereKey($itemId)->firstOrFail();
                $item->cantidad_final = $quantity;
                $item->save();
            }
            $locked->observacion = $data['observacion'] ?? null;
            $locked->save();
        });
        return back()->with('success', 'Borrador actualizado. Todavía no se ha descontado stock.');
    }


    public function pdf(ProductionOrderSupplyGuide $guide)
    {
        $guide->load(['productionOrder.product', 'items']);

        return Pdf::loadView('production_supply_guides.pdf', compact('guide'))
            ->setPaper('a4', 'landscape')
            ->stream('guia-salida-OP-' . $guide->productionOrder->number . '.pdf');
    }

    public function destroyDraft(ProductionOrderSupplyGuide $guide)
    {
        DB::transaction(function () use ($guide) {
            $locked = ProductionOrderSupplyGuide::whereKey($guide->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->estado !== 'BORRADOR') {
                throw ValidationException::withMessages([
                    'guide' => 'Solo se pueden eliminar guías en estado BORRADOR. Las guías confirmadas conservan su historial y movimientos.'
                ]);
            }

            $locked->items()->delete();
            $locked->delete();
        });

        return redirect()->route('production-supply-guides.index')
            ->with('success', 'Borrador eliminado. Puedes generar una nueva guía para esta OP.');
    }

    public function confirm(ProductionOrderSupplyGuide $guide)
    {
        DB::transaction(function () use ($guide) {
            $lockedGuide = ProductionOrderSupplyGuide::whereKey($guide->id)->lockForUpdate()->firstOrFail();
            if ($lockedGuide->estado !== 'BORRADOR') {
                throw ValidationException::withMessages(['guide' => 'Esta guía ya fue confirmada. No se puede volver a descontar stock.']);
            }
            $order = ProductionOrder::whereKey($lockedGuide->production_order_id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'FINALIZADA' || !$order->supplies_eligible_at) {
                throw ValidationException::withMessages(['order' => 'La OP ya no es elegible para confirmar esta guía.']);
            }
            if ((float) $lockedGuide->cantidad_producida !== (float) $order->produced_quantity) {
                throw ValidationException::withMessages(['order' => 'La cantidad producida de la OP cambió después de crear el borrador. Elimina el borrador y vuelve a generarlo.']);
            }

            foreach ($lockedGuide->items as $item) {
                if (!isset(self::MATERIALS[$item->tipo])) throw ValidationException::withMessages(['item' => 'Tipo de suministro inválido.']);
                [$model, $movementModel, $foreignKey] = self::MATERIALS[$item->tipo];
                $material = $model::whereKey($item->material_id)->lockForUpdate()->first();
                if (!$material || !$material->activo) {
                    throw ValidationException::withMessages(['stock' => "El suministro {$item->material_nombre} ya no está activo o no existe."]);
                }
                $quantity = (float) $item->cantidad_final;
                if ($quantity <= 0) throw ValidationException::withMessages(['stock' => 'Todas las cantidades deben ser mayores a cero.']);
                $before = (float) $material->stock_actual;
                if ($quantity > $before) {
                    throw ValidationException::withMessages(['stock' => "Stock insuficiente de {$item->material_nombre}. Disponible: " . number_format($before, 2) . '; requerido: ' . number_format($quantity, 2)]);
                }
                $after = round($before - $quantity, 2);
                $reference = 'OP ' . $order->number . ' | Guía #' . $lockedGuide->id;
                $movementModel::create([
                    $foreignKey => $material->id,
                    'tipo' => 'SALIDA',
                    'cantidad' => $quantity,
                    'motivo' => 'Guía de salida por OP',
                    'referencia' => $reference,
                    'saldo_post' => $after,
                    'stock_before' => $before,
                    'user_id' => auth()->id(),
                ]);
                $material->stock_actual = $after;
                $material->save();
                $item->stock_before = $before;
                $item->saldo_post = $after;
                $item->save();
            }

            $lockedGuide->estado = 'CONFIRMADA';
            $lockedGuide->confirmed_by = auth()->id();
            $lockedGuide->confirmed_at = now();
            $lockedGuide->save();
        });

        return redirect()->route('production-supply-guides.index')->with('success', 'Guía confirmada. Se registraron los movimientos y se descontó el stock una sola vez.');
    }
}
