<?php

namespace App\Services;

use App\Models\{
    SupplyReceipt, SupplyReceiptItem, Label, Sticker, Caja, Precinto,
    LabelMovement, StickerMovement, CajaMovement, PrecintoMovement,
    SupplyDispatchItem
};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplyReceiptService
{
    private const MATERIALS = [
        'LABEL' => [Label::class, LabelMovement::class, 'label_id'],
        'STICKER' => [Sticker::class, StickerMovement::class, 'sticker_id'],
        'CAJA' => [Caja::class, CajaMovement::class, 'caja_id'],
        'PRECINTO' => [Precinto::class, PrecintoMovement::class, 'precinto_id'],
    ];

    public function crear(array $data, int $userId): SupplyReceipt
    {
        return DB::transaction(function () use ($data, $userId) {
            $tipo = strtoupper($data['tipo']);
            if (!in_array($tipo, ['COMPRA', 'AJUSTE', 'DEVOLUCION'], true)) {
                throw ValidationException::withMessages(['tipo' => 'Tipo de guía no válido.']);
            }
            if ($tipo === 'COMPRA' && empty($data['supplier_id'])) {
                throw ValidationException::withMessages(['supplier_id' => 'Selecciona un proveedor para una compra.']);
            }

            $receipt = SupplyReceipt::create([
                'numero' => 'TEMP-' . uniqid(),
                'tipo' => $tipo,
                'fecha' => $data['fecha'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'tipo_documento' => $data['tipo_documento'] ?? null,
                'numero_documento' => $data['numero_documento'] ?? null,
                'motivo' => $data['motivo'] ?? null,
                'observacion' => $data['observacion'] ?? null,
                'estado' => 'BORRADOR',
                'total' => 0,
                'user_id' => $userId,
            ]);
            $receipt->update(['numero' => 'GI-' . str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT)]);

            $total = 0;
            foreach ($data['items'] as $item) {
                $materialType = strtoupper($item['tipo_material']);
                if (!isset(self::MATERIALS[$materialType])) {
                    throw ValidationException::withMessages(['items' => 'Tipo de suministro no válido.']);
                }
                $qty = (float) $item['cantidad'];
                if ($qty <= 0) {
                    throw ValidationException::withMessages(['items' => 'La cantidad debe ser mayor que cero.']);
                }

                $movement = $tipo === 'AJUSTE'
                    ? strtoupper($item['tipo_movimiento'] ?? 'ENTRADA')
                    : 'ENTRADA';
                if (!in_array($movement, ['ENTRADA', 'SALIDA'], true) ||
                    ($tipo !== 'AJUSTE' && $movement !== 'ENTRADA')) {
                    throw ValidationException::withMessages(['items' => 'El tipo de movimiento no corresponde a la guía.']);
                }

                $cost = isset($item['costo_unitario']) && $item['costo_unitario'] !== ''
                    ? (float) $item['costo_unitario'] : null;
                if ($tipo === 'COMPRA' && ($cost === null || $cost < 0)) {
                    throw ValidationException::withMessages(['items' => 'Cada suministro comprado requiere costo unitario.']);
                }

                $dispatchItemId = $tipo === 'DEVOLUCION' ? ($item['supply_dispatch_item_id'] ?? null) : null;
                if ($tipo === 'DEVOLUCION' && !$dispatchItemId) {
                    throw ValidationException::withMessages(['items' => 'Cada devolución debe vincularse a un detalle de despacho.']);
                }

                $subtotal = $cost === null ? null : round($qty * $cost, 2);
                $total += $subtotal ?? 0;

                $receipt->items()->create([
                    'tipo_material' => $materialType,
                    'material_id' => (int) $item['material_id'],
                    'cantidad' => $qty,
                    'tipo_movimiento' => $movement,
                    'costo_unitario' => $cost,
                    'subtotal' => $subtotal,
                    'observacion' => $item['observacion'] ?? null,
                    'supply_dispatch_item_id' => $dispatchItemId,
                ]);
            }
            if ($receipt->items()->count() === 0) {
                throw ValidationException::withMessages(['items' => 'Agrega al menos un suministro.']);
            }
            $receipt->update(['total' => round($total, 2)]);
            return $receipt->load('items');
        });
    }

    public function confirmar(SupplyReceipt $receipt, int $userId): SupplyReceipt
    {
        return DB::transaction(function () use ($receipt, $userId) {
            $receipt = SupplyReceipt::with('items')->lockForUpdate()->findOrFail($receipt->id);
            if ($receipt->estado !== 'BORRADOR') {
                throw ValidationException::withMessages(['estado' => 'Solo se pueden confirmar guías en borrador.']);
            }

            foreach ($receipt->items as $item) {
                [$modelClass, $movementClass, $foreignKey] = self::MATERIALS[$item->tipo_material]
                    ?? throw ValidationException::withMessages(['items' => 'Tipo de suministro desconocido.']);

                $material = $modelClass::whereKey($item->material_id)->lockForUpdate()->first();
                if (!$material || !$material->activo) {
                    throw ValidationException::withMessages(['items' => 'El suministro no existe o está inactivo.']);
                }

                if ($receipt->tipo === 'DEVOLUCION') {
                    $dispatchItem = SupplyDispatchItem::with('orderItem')->lockForUpdate()
                        ->find($item->supply_dispatch_item_id);
                    if (!$dispatchItem) {
                        throw ValidationException::withMessages(['items' => 'No se encontró el detalle del despacho vinculado.']);
                    }
                    $orderItem = $dispatchItem->orderItem;
                    if (!$orderItem ||
                        strtoupper($orderItem->tipo_material) !== $item->tipo_material ||
                        (int) $orderItem->material_id !== (int) $item->material_id) {
                        throw ValidationException::withMessages(['items' => 'El suministro no coincide con el despacho seleccionado.']);
                    }
                    $alreadyReturned = SupplyReceiptItem::where('supply_dispatch_item_id', $dispatchItem->id)
                        ->whereHas('receipt', function ($q) use ($receipt) {
                            $q->where('estado', 'CONFIRMADA')->where('id', '<>', $receipt->id);
                        })->sum('cantidad');
                    if ((float) $alreadyReturned + (float) $item->cantidad > (float) $dispatchItem->cantidad) {
                        throw ValidationException::withMessages(['items' => 'La devolución supera la cantidad despachada menos las devoluciones anteriores.']);
                    }
                }

                $before = (float) $material->stock_actual;
                $isEntry = $item->tipo_movimiento === 'ENTRADA';
                if (!$isEntry && $before < (float) $item->cantidad) {
                    throw ValidationException::withMessages(['items' => "Stock insuficiente para {$material->nombre}."]);
                }
                $after = $isEntry ? $before + (float) $item->cantidad : $before - (float) $item->cantidad;

                $movementClass::create([
                    $foreignKey => $material->id,
                    'tipo' => $item->tipo_movimiento,
                    'cantidad' => $item->cantidad,
                    'motivo' => match ($receipt->tipo) {
                        'COMPRA' => 'Ingreso por compra',
                        'AJUSTE' => 'Ajuste de inventario',
                        'DEVOLUCION' => 'Devolución de planta',
                    },
                    'referencia' => $receipt->numero,
                    'saldo_post' => $after,
                    'stock_before' => $before,
                    'user_id' => $userId,
                    'supply_receipt_id' => $receipt->id,
                    'supply_receipt_item_id' => $item->id,
                ]);
                $material->update(['stock_actual' => $after]);
            }

            $receipt->update([
                'estado' => 'CONFIRMADA',
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);
            return $receipt->fresh(['items', 'supplier', 'user', 'confirmedBy']);
        });
    }

    public function cancelar(SupplyReceipt $receipt): SupplyReceipt
    {
        if ($receipt->estado !== 'BORRADOR') {
            throw ValidationException::withMessages(['estado' => 'Solo se pueden cancelar guías en borrador.']);
        }
        $receipt->update(['estado' => 'ANULADA', 'cancelled_at' => now()]);
        return $receipt;
    }
}
