<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Controlador aislado para consultar y migrar la información confirmada
 * de preparación (lote, fechas y cantidad preparada visible).
 *
 * IMPORTANTE:
 * - No crea despachos.
 * - No descuenta products.stock ni existencias físicas.
 * - En SUPERMERCADO refleja en cantidad_despachada el retiro físico real
 *   registrado desde Mobile, para que la pantalla muestre lo efectivamente retirado.
 * - No confirma el despacho formal ni descuenta existencias: eso ocurre al formalizar la salida.
 */
class OrderInformationMigrationController extends Controller
{
    public function migrate(OrderDetail $detail)
    {
        $result = DB::transaction(function () use ($detail) {
            $locked = OrderDetail::query()
                ->whereKey($detail->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($locked->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $orderType = strtoupper(trim((string) $order->tipo_orden));
            $requested = (float) ($locked->cantidad_solicitada ?? 0);
            $prepared = (float) ($locked->cantidad_preparada ?? 0);

            if (!Schema::hasColumn('order_details', 'cantidad_migrada')) {
                throw ValidationException::withMessages([
                    'migracion' => 'Falta la columna order_details.cantidad_migrada. Ejecuta primero el SQL de actualización de estructura.',
                ]);
            }

            if ($requested > 0 && $prepared + 0.000001 < $requested) {
                $this->ensureAdmin();
            }

            if (!$locked->informacion_confirmada_at) {
                throw ValidationException::withMessages([
                    'confirmacion' => 'Primero debes confirmar el lote y las fechas del producto.',
                ]);
            }

            $pickingsTableExists = Schema::hasTable('order_reservation_pickings');
            $retiradoMobile = $pickingsTableExists
                ? (float) DB::table('order_reservation_pickings')
                    ->where('order_detail_id', $locked->id)
                    ->sum('cantidad')
                : 0.0;

            if ($retiradoMobile > $requested + 0.000001) {
                throw ValidationException::withMessages([
                    'confirmacion' => 'La cantidad retirada desde Mobile supera la cantidad solicitada. Revisa los retiros antes de migrar.',
                ]);
            }

            $preparedBy = $locked->informacion_confirmada_preparado_por
                ?? $locked->preparado_por;

            if (!$preparedBy && Schema::hasTable('mobile_order_preparations')
                && Schema::hasColumn('mobile_order_preparations', 'updated_by')) {
                $preparedBy = DB::table('mobile_order_preparations')
                    ->where('order_detail_id', $locked->id)
                    ->value('updated_by');
            }

            if (!$preparedBy && Schema::hasTable('mobile_order_preparation_logs')) {
                $preparedBy = DB::table('mobile_order_preparation_logs')
                    ->where('order_detail_id', $locked->id)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->value('user_id');
            }

            // Para SUPERMERCADO solo se migra como cantidad despachada lo que
            // el operario retiró realmente desde Mobile. cantidad_preparada por sí
            // sola no acredita un retiro físico.
            if ($orderType === 'SUPERMERCADO') {
                if ($retiradoMobile <= 0) {
                    throw ValidationException::withMessages([
                        'migracion' => 'No hay retiros físicos registrados en Mobile para migrar. Registra primero las cantidades realmente retiradas.',
                    ]);
                }
                $cantidadMigrada = $retiradoMobile;
            } elseif (in_array($orderType, ['LOCAL', 'ENCOMIENDA'], true)) {
                $cantidadMigrada = $retiradoMobile > 0
                    ? $retiradoMobile
                    : (float) ($locked->cantidad_despachada ?? 0);
            } else {
                $cantidadMigrada = $retiradoMobile > 0 ? $retiradoMobile : $prepared;
            }

            if ($cantidadMigrada > $requested + 0.000001) {
                throw ValidationException::withMessages([
                    'migracion' => 'La cantidad migrada no puede superar la cantidad solicitada.',
                ]);
            }

            // Repetir la petición recalcula y persiste el mismo total de retiros,
            // sin duplicar movimientos ni afectar existencias.
            $migratedAt = $locked->informacion_migrada_at ?: now();

            $changes = [
                'lote' => $locked->informacion_confirmada_lote,
                'fecha_produccion' => $locked->informacion_confirmada_produccion,
                'fecha_vencimiento' => $locked->informacion_confirmada_vencimiento,
                'preparado_por' => $preparedBy,
                'informacion_migrada_at' => $migratedAt,
                'informacion_migrada_por' => $locked->informacion_migrada_por ?: Auth::id(),
                'cantidad_migrada' => $cantidadMigrada,
            ];

            // La pantalla de pedido utiliza cantidad_despachada para la columna
            // DESPACHADO. En SUPERMERCADO se refleja allí el retiro físico ya hecho
            // por Mobile, aunque despacho_confirmado siga false hasta formalizarlo.
            // En el despacho formal se crearán los documentos/movimientos y solo
            // se descontará el stock global; la existencia física no se descuenta otra vez.
            if ($orderType === 'SUPERMERCADO' && $retiradoMobile > 0) {
                $visibleDispatched = max(
                    (float) ($locked->cantidad_despachada ?? 0),
                    $retiradoMobile
                );
                $changes['cantidad_despachada'] = $visibleDispatched;
                $changes['subtotal'] = round($visibleDispatched * (float) ($locked->precio_unitario ?? 0), 2);
                $changes['estado_item'] = $visibleDispatched + 0.000001 >= $requested
                    ? 'COMPLETO'
                    : 'PARCIAL';
            } elseif (in_array($orderType, ['LOCAL', 'ENCOMIENDA'], true) && $retiradoMobile > 0) {
                $visibleDispatched = max(
                    (float) ($locked->cantidad_despachada ?? 0),
                    $retiradoMobile
                );
                $changes['cantidad_despachada'] = $visibleDispatched;
                $changes['subtotal'] = round($visibleDispatched * (float) ($locked->precio_unitario ?? 0), 2);
                $changes['estado_item'] = $visibleDispatched + 0.000001 >= $requested
                    ? 'COMPLETO'
                    : 'PARCIAL';
            }
            $locked->forceFill($changes)->save();

            return [
                'success' => true,
                'message' => $orderType === 'SUPERMERCADO'
                    ? 'Información migrada. La cantidad retirada desde Mobile ya se refleja en la columna Despachado; el despacho formal y el ajuste del stock global siguen pendientes.'
                    : 'Información migrada. Se reflejó el retiro Mobile registrado sin volver a descontar inventario.',
                'order_type' => $orderType,
                'detail_id' => $locked->id,
                'cantidad_migrada' => (float) ($locked->cantidad_migrada ?? 0),
                'cantidad_despachada' => (float) ($locked->cantidad_despachada ?? 0),
                'cantidad_pendiente_despacho' => max(0, $requested - (float) ($locked->cantidad_despachada ?? 0)),
                'subtotal' => (float) ($locked->subtotal ?? 0),
                'despacho_confirmado' => (bool) ($locked->despacho_confirmado ?? false),
                'lote' => $locked->lote,
                'fecha_produccion' => $locked->fecha_produccion,
                'fecha_vencimiento' => $locked->fecha_vencimiento,
                'migrated_at' => $migratedAt->toIso8601String(),
            ];
        }, 3);

        return response()->json($result);
    }

    /**
     * Endpoint para la vista de pedidos: conserva el contrato anterior de
     * preparación y añade migrated_quantity sin confundirlo con el despacho.
     */
    public function progress(Order $order)
    {
        if (!Schema::hasColumn('order_details', 'cantidad_migrada')) {
            return response()->json([
                'message' => 'Falta la columna order_details.cantidad_migrada. Ejecuta el SQL de actualización.',
            ], 500);
        }

        $details = $order->details()->get();
        $orderType = strtoupper(trim((string) $order->tipo_orden));
        $requested = (float) $details->sum('cantidad_solicitada');
        $prepared = (float) $details->sum('cantidad_preparada');

        $detailRows = $details->map(function ($detail) use ($orderType) {
            $pickings = collect();

            if (Schema::hasTable('order_reservation_pickings')) {
                $query = DB::table('order_reservation_pickings as p')
                    ->leftJoin('users as u', 'u.id', '=', 'p.user_id');

                if (Schema::hasTable('almacen_ubicaciones')) {
                    $query->leftJoin('almacen_ubicaciones as a', 'a.id', '=', 'p.ubicacion_id');
                    $locationExpression = "CONCAT_WS('-', a.nivel, a.fila, COALESCE(a.espacio::text, a.slot::text))";
                } else {
                    $locationExpression = "' '";
                }

                $pickings = $query
                    ->where('p.order_detail_id', $detail->id)
                    ->orderBy('p.created_at')
                    ->orderBy('p.id')
                    ->get([
                        'p.id', 'p.ubicacion_id', 'p.lote', 'p.fecha_vencimiento',
                        'p.cantidad', 'p.created_at', 'u.name as user_name',
                        DB::raw($locationExpression . ' as ubicacion_nombre'),
                    ]);
            }

            $migratedAt = $detail->informacion_migrada_at;
            $dispatched = (float) ($detail->cantidad_despachada ?? 0);
            $migratedQuantity = $migratedAt
                ? (float) ($detail->cantidad_migrada ?? 0)
                : 0.0;

            $confirmedUser = $detail->informacion_confirmada_por
                ? DB::table('users')->where('id', $detail->informacion_confirmada_por)->value('name')
                : null;
            $preparedUser = $detail->preparado_por
                ? DB::table('users')->where('id', $detail->preparado_por)->value('name')
                : null;

            return [
                'id' => $detail->id,
                'requested' => (float) ($detail->cantidad_solicitada ?? 0),
                'prepared' => (float) ($detail->cantidad_preparada ?? 0),
                'dispatched' => $dispatched,
                'pending' => max(0, (float) ($detail->cantidad_solicitada ?? 0) - $dispatched),
                'migrated_at' => $migratedAt,
                'migrated_quantity' => $migratedQuantity,
                'lot' => $detail->lote,
                'expiry' => $detail->fecha_vencimiento,
                'dispatch_confirmed' => (bool) ($detail->despacho_confirmado ?? false),
                'unit_price' => (float) ($detail->precio_unitario ?? 0),
                'pickings' => $pickings->map(fn ($p) => [
                    'id' => $p->id,
                    'location' => $p->ubicacion_nombre ?: ('Ubicación #' . $p->ubicacion_id),
                    'lot' => $p->lote ?: 'SIN-LOTE',
                    'expiry' => $p->fecha_vencimiento,
                    'quantity' => (float) $p->cantidad,
                    'user' => $p->user_name,
                    'created_at' => $p->created_at,
                ])->values(),
                'confirmed_at' => $detail->informacion_confirmada_at,
                'confirmed_by' => $detail->informacion_confirmada_por,
                'confirmed_lote' => $detail->informacion_confirmada_lote,
                'confirmed_produccion' => $detail->informacion_confirmada_produccion,
                'confirmed_vencimiento' => $detail->informacion_confirmada_vencimiento,
                'confirmed_user' => $confirmedUser,
                'prepared_by' => $detail->preparado_por,
                'prepared_user' => $preparedUser,
                'prepared_at' => $detail->fecha_preparacion,
            ];
        })->values();

        return response()->json([
            'order_id' => $order->id,
            'order_type' => $orderType,
            'requested' => $requested,
            'prepared' => $prepared,
            'pending' => max(0, $requested - $prepared),
            'percent' => $requested > 0 ? min(100, round(($prepared / $requested) * 100, 1)) : 0,
            'details' => $detailRows,
        ]);
    }

    private function ensureAdmin(): void
    {
        $role = strtolower(trim((string) (Auth::user()?->role ?? '')));
        if ($role !== 'admin') {
            abort(403, 'Esta acción está reservada para el administrador.');
        }
    }
}
