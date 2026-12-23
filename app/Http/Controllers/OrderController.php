<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Client;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\OrderDetail;
use App\Models\Caja;
use App\Models\CajaMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use App\Services\Barcode\Code128Generator;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\Barcode\Ean13Generator;


class OrderController extends Controller
{
public function actualizarDocumentos(
    Request $request,
    Order $order
) {
    $data = $request->validate([
        'factura_asociada' => [
            'nullable',
            'string',
            'max:255',
        ],

        'guia_asociada' => [
            'nullable',
            'string',
            'max:255',
        ],
    ]);

    $order->update([
        'factura_asociada' =>
            $data['factura_asociada'] ?: null,

        'guia_asociada' =>
            $data['guia_asociada'] ?: null,
    ]);

    return back()->with(
        'success',
        'Factura y guía asociadas correctamente.'
    );
}

    public function etiquetasBultos(Order $order)
{
    $order->load([
        'client',
        'bultos.detalles.product',
    ]);

    $bultos = $order->bultos;

    if ($bultos->isEmpty()) {
        return back()->with('error', 'La orden no tiene bultos creados.');
    }

    $pdf = Pdf::loadView(
        'orders.pdf.etiqueta-bulto',
        compact('bultos')
    );

    $width  = 90 * 2.83464567;
    $height = 70 * 2.83464567;

    $pdf->setPaper([
        0,
        0,
        $width,
        $height
    ]);

    return $pdf->stream(
        'etiquetas-bultos-' . $order->id . '.pdf'
    );
}
    public function etiquetaBulto(\App\Models\Bulto $bulto)
{
    $bulto->load([
        'order.client',
        'order.bultos',
        'detalles.product',
    ]);

    $pdf = Pdf::loadView(
        'orders.pdf.etiqueta-bulto',
        compact('bulto')
    );

    $width  = 100 * 2.83464567;
    $height = 70 * 2.83464567;

    $pdf->setPaper([
        0,
        0,
        $width,
        $height
    ]);

    return $pdf->stream(
        'etiqueta-bulto-' . $bulto->id . '.pdf'
    );
}
    public function etiquetaLocal(OrderDetail $item)
{
    $item->load([
        'product',
        'order.client',
    ]);

    $width  = 90 * 2.83464567;
    $height = 70 * 2.83464567;

    $pdf = Pdf::loadView('orders.pdf.etiqueta', [
        'item' => $item,
    ]);

    $pdf->setPaper([
        0,
        0,
        $width,
        $height
    ]);

    return $pdf->stream(
        'etiqueta-local-' . $item->id . '.pdf'
    );
}

public function etiqueta(OrderDetail $item)
{
    $item->load('product', 'order.client');

    $cpc = $item->product->cantidad_por_caja ?? 1;
    $cpc = $cpc > 0 ? $cpc : 1;

    $cajas = floor($item->cantidad_despachada / $cpc);
    $sueltas = $item->cantidad_despachada % $cpc;

    // ── Clientes que requieren código de PRODUCTO en vez de código de caja ──
    $clientesConCodigoDeProducto = [
        'HIPERMERCADOS TOTTUS ORIENTE SAC',
        'HIPERMERCADOS TOTTUS S.A',
    ];

    $razonSocial = strtoupper(trim($item->order->client->razon_social ?? ''));
    $usaCodigoDeProducto = in_array($razonSocial, $clientesConCodigoDeProducto, true);

    $codigoParaEtiqueta = $usaCodigoDeProducto
        ? ($item->product->barcode ?? '')
        : ($item->product->box_barcode ?? '');

    $barcode = null;

    if ($codigoParaEtiqueta) {
        if ($usaCodigoDeProducto) {
            // Tottus usa EAN/JAN-13 según su software de etiquetado
            $svg = Ean13Generator::generateSvgMm($codigoParaEtiqueta, 0.38, 23);
        } else {
            $svg = Code128Generator::generateSvg($codigoParaEtiqueta, 1.5, 60);
        }
        $barcode = 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    // 90mm x 70mm (horizontal) → puntos (1mm = 2.83464567 pt)
    $width = 60 * 2.83464567;
    $height = 105 * 2.83464567;

    $pdf = Pdf::loadView('orders.pdf.etiqueta-barra', [
        'item' => $item,
        'cantidadPorCaja' => $cpc,
        'cajas' => $cajas,
        'sueltas' => $sueltas,
        'barcode' => $barcode,
        'codigoMostrado' => $codigoParaEtiqueta,
    ])->setPaper([0, 0, $width, $height], 'landscape');

    return $pdf->stream('etiqueta-' . $item->id . '.pdf');
}
    public function updateLote(Request $request, OrderDetail $item)
{
    $validated = $request->validate([
        'lote' => 'nullable|string|max:100',
        'fecha_vencimiento' => 'nullable|date',
    ]);

    $item->update($validated);

    return back()->with('success', 'Lote y vencimiento actualizados correctamente.');
}
    public function cartaCalidad(Order $order)
{
    $detalles = $order->details()
        ->with('product')
        ->where('cantidad_despachada', '>', 0)
        ->get();

    $pdf = \PDF::loadView('orders.carta_calidad', compact('order', 'detalles'));

    $pdf->setPaper('a4', 'portrait');

    return $pdf->stream('carta-calidad-' . $order->numero_orden . '.pdf');
}

    public function pedidos()
{
    $orders = \App\Models\Order::where('estado', '!=', 'COMPLETO')
        ->latest()
        ->get();

    return view('orders.pedidos', compact('orders'));
}

    public function cerrar(Order $order)
{
    $esAdmin = strtolower(trim((string) auth()->user()->role)) === 'admin';

    DB::transaction(function () use ($order, $esAdmin) {
        $lockedOrder = Order::whereKey($order->id)
            ->lockForUpdate()
            ->firstOrFail();

        $details = OrderDetail::where('order_id', $lockedOrder->id)
            ->lockForUpdate()
            ->get();

        if ($details->isEmpty()) {
            throw ValidationException::withMessages([
                'order' => 'No se puede cerrar un pedido sin productos.',
            ]);
        }

        $pendientes = $details->filter(function ($detail) {
            return (float) $detail->cantidad_despachada
                < (float) $detail->cantidad_solicitada;
        });

        $totalDespachado = (float) $details->sum(
            fn ($detail) => (float) $detail->cantidad_despachada
        );

        $tieneDespacho = DB::table('order_dispatches as d')
            ->where('d.order_id', $lockedOrder->id)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('order_dispatch_details as odd')
                    ->whereColumn('odd.order_dispatch_id', 'd.id');
            })
            ->exists();

        // Solo LOCAL/ENCOMIENDA conservan la excepción administrativa ligada
        // a retiros Mobile. SUPERMERCADO siempre exige al menos un despacho
        // formal con detalle; ser administrador permite cerrar con faltantes,
        // pero nunca cerrar sin trazabilidad de salida.
        $tipoOrden = strtoupper(trim((string) $lockedOrder->tipo_orden));
        $esLocalOEncomiendaAdmin = $esAdmin
            && in_array($tipoOrden, ['LOCAL', 'ENCOMIENDA'], true);

        if ($tipoOrden === 'SUPERMERCADO' && Schema::hasTable('order_reservation_pickings')
            && Schema::hasColumn('order_dispatch_details', 'picking_id')) {
            $retirosPendientesFormalizar = DB::table('order_reservation_pickings as p')
                ->where('p.order_id', $lockedOrder->id)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('order_dispatch_details as odd')
                        ->whereColumn('odd.picking_id', 'p.id');
                })
                ->exists();

            if ($retirosPendientesFormalizar) {
                throw ValidationException::withMessages([
                    'order' => 'No se puede cerrar SUPERMERCADO: hay retiros Mobile que todavía no se han formalizado en un despacho.',
                ]);
            }
        }

        if (!$esLocalOEncomiendaAdmin && ($totalDespachado <= 0 || !$tieneDespacho)) {
            throw ValidationException::withMessages([
                'order' => 'No se puede cerrar el pedido porque todavía no existe un despacho físico formalizado con sus detalles.',
            ]);
        }

        // El cierre con cantidades pendientes es una excepción administrativa.
        if ($pendientes->isNotEmpty() && !$esAdmin) {
            $resumen = $pendientes->map(function ($detail) {
                $faltante = max(
                    0,
                    (float) $detail->cantidad_solicitada
                        - (float) $detail->cantidad_despachada
                );

                return 'Detalle #' . $detail->id . ': faltan '
                    . number_format($faltante, 2, '.', '') . ' unidades';
            })->implode('; ');

            throw ValidationException::withMessages([
                'order' => 'El pedido tiene cantidades pendientes. Solo un administrador puede cerrarlo con faltantes. ' . $resumen,
            ]);
        }

        // Al cerrar, liberar cualquier saldo reservado que no llegó a despacharse.
        DB::table('order_stock_reservations')
            ->where('order_id', $lockedOrder->id)
            ->where('estado', 'ACTIVA')
            ->update([
                'estado' => 'LIBERADA',
                'released_at' => now(),
                'updated_at' => now(),
            ]);

        if ($pendientes->isNotEmpty()) {
            $resumen = $pendientes->map(function ($detail) {
                $solicitada = (float) $detail->cantidad_solicitada;
                $despachada = (float) $detail->cantidad_despachada;
                $faltante = max(0, $solicitada - $despachada);

                return 'Detalle #' . $detail->id
                    . ': solicitado ' . number_format($solicitada, 2, '.', '')
                    . ', despachado ' . number_format($despachada, 2, '.', '')
                    . ', faltante ' . number_format($faltante, 2, '.', '');
            })->implode('; ');

            $notaCierre = '[CIERRE ADMINISTRATIVO CON FALTANTES - '
                . now()->format('Y-m-d H:i:s') . '] '
                . 'Usuario: ' . (auth()->user()->name ?? auth()->id())
                . '. ' . $resumen;

            $observacionesActuales = trim((string) $lockedOrder->observaciones);
            $lockedOrder->observaciones = $observacionesActuales === ''
                ? $notaCierre
                : $observacionesActuales . "\n" . $notaCierre;
        }

        // LOCAL: el retiro real se registra en order_reservation_pickings.
        // cantidad_despachada/subtotal pueden seguir en cero porque el retiro
        // Mobile no pasa por la confirmación formal de despacho. Por eso el
        // importe se calcula con la cantidad efectivamente retirada por línea.
        // Si una línea no tiene pickings, se conserva el respaldo histórico
        // de cantidad_despachada. ENCOMIENDA no se modifica.
        if ($tipoOrden === 'LOCAL') {
            $subtotalLocal = 0.0;

            foreach ($details as $detail) {
                $cantidadRetirada = (float) DB::table('order_reservation_pickings')
                    ->where('order_detail_id', $detail->id)
                    ->sum('cantidad');

                if ($cantidadRetirada <= 0) {
                    $cantidadRetirada = (float) ($detail->cantidad_despachada ?? 0);
                }

                $subtotalLocal += $cantidadRetirada * (float) ($detail->precio_unitario ?? 0);
            }

            $subtotalLocal = round($subtotalLocal, 2);
            $igvLocal = round($subtotalLocal * 0.18, 2);

            $lockedOrder->subtotal = $subtotalLocal;
            $lockedOrder->igv = $igvLocal;
            $lockedOrder->total = round($subtotalLocal + $igvLocal, 2);
        }

        $lockedOrder->estado = 'COMPLETO';

        // Registrar la fecha real del primer cierre sin sobrescribirla
        // si el pedido ya tenía una fecha de cierre.
        $lockedOrder->fecha_cierre = $lockedOrder->fecha_cierre ?? now();

        $lockedOrder->save();
    }, 3);

    return redirect('/pedidos')->with(
        'success',
        'Pedido cerrado correctamente. Las cantidades no despachadas se conservaron como faltantes y no se descontaron del inventario.'
    );
}

    public function destroy(Order $order)
{
    DB::transaction(function () use ($order) {
        // Bloquear el pedido para evitar que se elimine mientras otro proceso
        // registra reservas o confirma un despacho.
        $lockedOrder = Order::whereKey($order->id)
            ->lockForUpdate()
            ->firstOrFail();

        // Un pedido con cualquier historial FEFO o de despacho se conserva
        // para no romper las relaciones ni la trazabilidad física.
        $tieneReservas = DB::table('order_stock_reservations')
            ->where('order_id', $lockedOrder->id)
            ->exists();

        if ($tieneReservas) {
            throw ValidationException::withMessages([
                'order' => 'No se puede eliminar este pedido porque tiene historial de reservas FEFO. Conserva el pedido para mantener la trazabilidad.',
            ]);
        }

        $tieneDespachos = DB::table('order_dispatches')
            ->where('order_id', $lockedOrder->id)
            ->exists();

        if ($tieneDespachos) {
            throw ValidationException::withMessages([
                'order' => 'No se puede eliminar este pedido porque tiene confirmaciones o movimientos de despacho registrados.',
            ]);
        }

        // No eliminar automáticamente registros auxiliares cuya información
        // debe conservarse o cuya devolución requiere un flujo independiente.
        if ($lockedOrder->bultos()->exists()) {
            throw ValidationException::withMessages([
                'order' => 'No se puede eliminar este pedido porque tiene bultos registrados. Retira o gestiona los bultos antes de eliminarlo.',
            ]);
        }

        if ($lockedOrder->pallets()->exists()) {
            throw ValidationException::withMessages([
                'order' => 'No se puede eliminar este pedido porque tiene pallets asociados.',
            ]);
        }

        if ($lockedOrder->validations()->exists()) {
            throw ValidationException::withMessages([
                'order' => 'No se puede eliminar este pedido porque tiene validaciones registradas.',
            ]);
        }

        $details = OrderDetail::where('order_id', $lockedOrder->id)
            ->lockForUpdate()
            ->get();

        foreach ($details as $detail) {
            if ($detail->rechazos()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'No se puede eliminar el pedido porque uno de sus productos tiene registros de rechazo.',
                ]);
            }

            if ($detail->palletDetails()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'No se puede eliminar el pedido porque uno de sus productos está asociado a pallets.',
                ]);
            }

            if ($detail->validations()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'No se puede eliminar el pedido porque uno de sus productos tiene validaciones registradas.',
                ]);
            }
        }

        // Devolver a Caja los suministros consumidos por cada detalle antes
        // de eliminarlo. La operación completa se revierte si ocurre un error.
        foreach ($details as $detail) {
            $consumos = DB::table('order_detail_supplies')
                ->where('order_detail_id', $detail->id)
                ->lockForUpdate()
                ->get();

            foreach ($consumos as $consumo) {
                $material = Caja::whereKey($consumo->caja_id)
                    ->lockForUpdate()
                    ->first();

                if (!$material) {
                    throw ValidationException::withMessages([
                        'order' => 'No se puede eliminar el pedido porque no se encontró un suministro de Caja asociado a uno de sus detalles.',
                    ]);
                }

                $nuevoSaldo = (float) $material->stock_actual
                    + (float) $consumo->cantidad;

                CajaMovement::create([
                    'caja_id' => $material->id,
                    'tipo' => 'ENTRADA',
                    'cantidad' => $consumo->cantidad,
                    'motivo' => 'Devolución por eliminación de pedido',
                    'referencia' => 'Orden ' . $lockedOrder->id
                        . ' / Detalle ' . $detail->id
                        . ' / ' . $consumo->tipo_material,
                    'saldo_post' => $nuevoSaldo,
                ]);

                $material->stock_actual = $nuevoSaldo;
                $material->save();
            }

            $detail->delete();
        }

        $lockedOrder->delete();
    }, 3);

    return redirect()->route('orders.index')
        ->with('success', 'Pedido eliminado correctamente. Los suministros asociados fueron devueltos a Caja.');
}

    public function eliminarDeBulto(\App\Models\BultoDetalle $detalle)
{
    $bulto = $detalle->bulto;
    $product = $detalle->product;

    $cantidad = $detalle->cantidad;

    // 🔥 recalcular peso
    $pesoProducto = ($product->peso * $cantidad) / 1000;
    $pesoExtra = 0.5;
    $pesoTotal = $pesoProducto + $pesoExtra;

    // 🔥 restar peso
    $bulto->peso_total -= $pesoTotal;

    if ($bulto->peso_total < 0) {
        $bulto->peso_total = 0;
    }

    $bulto->save();

    // 🔥 eliminar registro
    $detalle->delete();

    return back()->with('success', '🗑 Producto eliminado del bulto');
}
    public function crearBulto(Order $order)
{
    $count = $order->bultos()->count() + 1;

    $order->bultos()->create([
        'nombre' => 'Bulto '.$count
    ]);

    return back();
}

public function agregarABulto(Request $request, \App\Models\Bulto $bulto)
{
    $product = \App\Models\Product::find($request->product_id);

    $cantidad = (int) $request->cantidad;

    // 🔥 VALIDACIÓN: NO EXCEDER LO SOLICITADO
    $totalEnBultos = $bulto->order->bultos
        ->flatMap->detalles
        ->where('product_id', $product->id)
        ->sum('cantidad');

    $detalleOrden = $bulto->order->details
        ->where('product_id', $product->id)
        ->first();

    $max = $detalleOrden->cantidad_solicitada;

    if (($totalEnBultos + $cantidad) > $max) {
        return back()->with('error', '❌ Excede lo solicitado');
    }

    // 🔥 PESO
    $pesoProducto = ($product->peso * $cantidad) / 1000;
    $pesoExtra = 0.5;
    $pesoTotal = $pesoProducto + $pesoExtra;

    // 🔥 GUARDAR
    $bulto->detalles()->create([
        'product_id' => $product->id,
        'cantidad' => $cantidad
    ]);

    $bulto->peso_total += $pesoTotal;
    $bulto->save();

    return back()->with('success', '✅ Producto agregado al bulto');
}
    public function dashboard()
{
    $data = Order::selectRaw('client_id, COUNT(*) as total')
        ->whereMonth('fecha_pedido', now()->month)
        ->groupBy('client_id')
        ->with('client')
        ->get();

    return view('dashboard', compact('data'));
}

public function historial(Request $request)
{
    $query = Order::with(['client', 'details'])
        ->where('estado', 'COMPLETO');

    // ── Filtro por fecha ──────────────────────────────────────────────
    if ($request->filled('fecha_inicio')) {
        $query->whereDate('fecha_pedido', '>=', $request->fecha_inicio);
    }
    if ($request->filled('fecha_fin')) {
        $query->whereDate('fecha_pedido', '<=', $request->fecha_fin);
    }

    // ── Filtro por cliente o número de orden ──────────────────────────
    if ($request->filled('cliente')) {
        $busqueda = $request->cliente;
        $query->where(function ($q) use ($busqueda) {
            $q->where('numero_orden', 'like', '%' . $busqueda . '%')
              ->orWhereHas('client', fn($c) =>
                  $c->where('razon_social', 'like', '%' . $busqueda . '%')
              );
        });
    }

    // ── Filtro por tipo de orden ──────────────────────────────────────
    if ($request->filled('tipo_orden')) {
        $query->where('tipo_orden', $request->tipo_orden);
    }

    // ── Ordenamiento ──────────────────────────────────────────────────
    match ($request->get('orden', 'fecha_desc')) {
        'fecha_asc'  => $query->orderBy('fecha_pedido', 'asc'),
        'total_desc' => $query->orderBy('total', 'desc'),
        'total_asc'  => $query->orderBy('total', 'asc'),
        default      => $query->orderBy('fecha_pedido', 'desc'),
    };

    $orders = $query->paginate(20)->withQueryString();

    // ── Datos para el gráfico de facturación mensual (últimos 6 meses) ─
    $chartQuery = Order::where('estado', 'COMPLETO');

    if ($request->filled('tipo_orden')) {
        $chartQuery->where('tipo_orden', $request->tipo_orden);
    }

    $datosGrafico = $chartQuery
    ->selectRaw("TO_CHAR(fecha_pedido, 'YYYY-MM') as mes, SUM(total) as monto, COUNT(*) as cant")
    ->whereDate('fecha_pedido', '>=', now()->subMonths(5)->startOfMonth())
    ->groupByRaw("TO_CHAR(fecha_pedido, 'YYYY-MM')")
    ->orderBy('mes')
    ->get();

    // Rellenar los 6 meses aunque no tengan datos
    $meses   = [];
    $montos  = [];
    $cantOrd = [];

    for ($i = 5; $i >= 0; $i--) {
        $fecha = now()->subMonths($i);
        $key   = $fecha->format('Y-m');

        $fila = $datosGrafico->firstWhere('mes', $key);

        $meses[]   = ucfirst($fecha->locale('es')->isoFormat('MMM YY'));
        $montos[]  = $fila ? (float) $fila->monto : 0;
        $cantOrd[] = $fila ? (int)   $fila->cant  : 0;
    }

    return view('orders.historial', compact(
        'orders',
        'meses',
        'montos',
        'cantOrd'
    ));
}

    public function operario(Order $order)
{
    $order->load('details.product');

    return view('orders.operario', compact('order'));
}
   public function pdf(Order $order)
{
    $order->load(['client','details.product']);

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
        'orders.pdf',
        compact('order')
    );

    return $pdf->stream(
        $order->numero_orden.'.pdf'
    );
}
public function pdfEncomienda(Order $order)
{
    $order->load([
        'client',
        'details.product',
        'bultos.detalles.product'
    ]);

    $pdf = Pdf::loadView(
        'orders.pdf_encomienda',
        compact('order')
    );

    $pdf->setPaper('A4', 'portrait');

    return $pdf->stream(
        'Encomienda_'.$order->numero_orden.'.pdf'
    );
}

    public function addProduct(Request $request, Order $order)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'cantidad_solicitada' => ['required', 'numeric', 'gt:0'],
            'precio_unitario' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $order) {
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->estado === 'COMPLETO') {
                throw ValidationException::withMessages([
                    'order' => 'No se pueden agregar productos a un pedido cerrado.',
                ]);
            }

            $product = Product::whereKey($data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            OrderDetail::create([
                'order_id' => $lockedOrder->id,
                'product_id' => $product->id,
                'cantidad_solicitada' => $data['cantidad_solicitada'],
                'cantidad_despachada' => 0,
                'precio_unitario' => $data['precio_unitario'],
                'subtotal' => 0,
                'estado_item' => 'INCOMPLETO',

                // El lote y vencimiento se asignan al reservar por FEFO,
                // no desde el registro general del producto.
                'lote' => null,
                'fecha_vencimiento' => null,
            ]);
        }, 3);

        return back()->with(
            'success',
            'Producto agregado al pedido. El lote y la ubicación se asignarán mediante FEFO al reservar.'
        );
    }

    public function stockPedidos()
    {
        $detalles = OrderDetail::with('product')
            ->whereHas('order', function ($query) {
                $query->where('estado', '!=', 'COMPLETO');
            })
            ->get();

        $productos = $detalles
            ->filter(fn ($item) => $item->product !== null)
            ->groupBy('product_id')
            ->map(function ($items) {
                $producto = $items->first()->product;

                $solicitado = (float) $items->sum(
                    fn ($item) => (float) $item->cantidad_solicitada
                );

                $despachado = (float) $items->sum(
                    fn ($item) => (float) $item->cantidad_despachada
                );

                $pendiente = max(0, $solicitado - $despachado);

                // Stock físico ubicado en partidas/lotes.
                $ubicado = (float) DB::table('almacen_existencias')
                    ->where('product_id', $producto->id)
                    ->sum('cantidad');

                // Reservas activas de todos los pedidos, sin descontarlas
                // del stock físico.
                $reservado = (float) DB::table('order_stock_reservations as r')
                    ->join(
                        'almacen_existencias as ae',
                        'ae.id',
                        '=',
                        'r.almacen_existencia_id'
                    )
                    ->where('ae.product_id', $producto->id)
                    ->where('r.estado', 'ACTIVA')
                    ->sum('r.cantidad');

                $disponible = max(0, $ubicado - $reservado);
                $stockGlobal = (float) ($producto->stock ?? 0);
                $faltante = max(0, $pendiente - $disponible);

                if ($pendiente <= 0) {
                    $estado = 'SIN PENDIENTE';
                } elseif ($disponible >= $pendiente) {
                    $estado = 'STOCK SUFICIENTE';
                } elseif ($disponible > 0) {
                    $estado = 'STOCK PARCIAL';
                } else {
                    $estado = 'SOLICITAR PRODUCCIÓN';
                }

                return [
                    'id' => $producto->id,
                    'codigo' => $producto->sku ?? $producto->barcode ?? '—',
                    'nombre' => $producto->nombre,
                    'solicitado' => $solicitado,
                    'despachado' => $despachado,
                    'pendiente' => $pendiente,

                    // Compatibilidad con consumidores actuales del endpoint.
                    'stock' => $stockGlobal,

                    // Desglose real de inventario para planificar pedidos.
                    'stock_global' => $stockGlobal,
                    'ubicado' => $ubicado,
                    'reservado' => $reservado,
                    'disponible' => $disponible,
                    'faltante' => $faltante,
                    'estado' => $estado,
                ];
            })
            ->filter(fn ($producto) => $producto['pendiente'] > 0)
            ->sortByDesc('faltante')
            ->values();

        return response()->json($productos);
    }

    public function index(Request $request)
{
    // Pedidos activos: se conserva el filtro actual por fecha de pedido.
    $query = Order::with('client')
        ->where('estado', '!=', 'COMPLETO');

    if ($request->filled('fecha_inicio')) {
        $query->whereDate('fecha_pedido', '>=', $request->fecha_inicio);
    }

    if ($request->filled('fecha_fin')) {
        $query->whereDate('fecha_pedido', '<=', $request->fecha_fin);
    }

    if ($request->filled('estado')) {
        $query->where('estado', $request->estado);
    }

    $orders = $query
        ->latest()
        ->paginate(20, ['*'], 'pagina_activos')
        ->withQueryString();

    // Pedidos cerrados: solo los que registraron su cierre en el día elegido.
    $fechaCierre = $request->input('fecha_cierre', now()->toDateString());

    if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', (string) $fechaCierre)
        || !\Illuminate\Support\Carbon::hasFormat($fechaCierre, 'Y-m-d')) {
        $fechaCierre = now()->toDateString();
    }

    $ordersCompletados = Order::with('client')
        ->where('estado', 'COMPLETO')
        ->whereDate('fecha_cierre', $fechaCierre)
        ->orderByDesc('fecha_cierre')
        ->paginate(20, ['*'], 'pagina_completados')
        ->withQueryString();

    return view(
        'orders.index',
        compact('orders', 'ordersCompletados', 'fechaCierre')
    );
}

    public function create()
    {
        $clients = Client::where('activo', true)
            ->orderBy('razon_social')
            ->get();

        return view(
            'orders.create',
            compact('clients')
        );
    }

    public function store(Request $request)
    {
        $request->validate([

            'client_id' => 'required',

            'tipo_orden' => 'required',

            'fecha_pedido' => 'required',

            'order_interna' => 'nullable|string|max:255',

        ]);

        $lastOrder = Order::max('id') + 1;

        $order = Order::create([

    'numero_orden' => 'ORD-'.str_pad(
        $lastOrder,
        6,
        '0',
        STR_PAD_LEFT
    ),

    'client_id' => $request->client_id,

    'tipo_orden' => $request->tipo_orden,

    'fecha_pedido' => $request->fecha_pedido,

    'fecha_entrega' => $request->fecha_entrega,

    'order_interna' => $request->order_interna,

    'estado' => 'INCOMPLETO',

    'observaciones' => $request->observaciones,

    'subtotal' => 0,

    'igv' => 0,

    'total' => 0

]);

        return redirect()
            ->route('orders.edit', $order)
            ->with(
                'success',
                'Orden creada correctamente'
            );
    }

    public function show(Order $order)
    {
        //
    }

    public function edit(Order $order)
{
    $order->load(['client','details.product','bultos.detalles.product']);

    // 🔥 ESTO FALTABA
    $products = \App\Models\Product::where('activo', true)
        ->orderBy('nombre')
        ->get();

    $tipo = strtoupper(trim($order->tipo_orden));

    if ($tipo == 'SUPERMERCADO') {
        $cajasInventario = Caja::where('activo', true)
            ->whereRaw('LOWER(nombre) NOT LIKE ?', ['separador%'])
            ->orderBy('nombre')
            ->get();

        $separadoresInventario = Caja::where('activo', true)
            ->whereRaw('LOWER(nombre) LIKE ?', ['separador%'])
            ->orderBy('nombre')
            ->get();

        $suministrosDetalle = DB::table('order_detail_supplies')
            ->whereIn('order_detail_id', $order->details->pluck('id'))
            ->get()
            ->groupBy('order_detail_id');

        // Trazabilidad de lotes realmente despachados para SUPERMERCADO.
        // Se consulta el detalle físico del despacho; no se modifica inventario.
        $lotesDespachadosPorDetalle = collect();
        if ($order->details->isNotEmpty()) {
            $lotesDespachadosPorDetalle = DB::table('order_dispatch_details as odd')
                ->join('order_dispatches as od', 'od.id', '=', 'odd.order_dispatch_id')
                ->where('od.order_id', $order->id)
                ->whereIn('odd.order_detail_id', $order->details->pluck('id'))
                ->select([
                    'odd.id',
                    'odd.order_detail_id',
                    'odd.product_id',
                    'odd.almacen_existencia_id',
                    'odd.ubicacion_id',
                    'odd.lote',
                    'odd.fecha_vencimiento',
                    'odd.cantidad',
                    'od.confirmed_at',
                ])
                ->orderBy('odd.order_detail_id')
                ->orderByRaw('CASE WHEN odd.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
                ->orderBy('odd.fecha_vencimiento', 'desc')
                ->orderBy('odd.id')
                ->get()
                ->groupBy('order_detail_id');
        }

        // Fecha principal del producto: la más lejana entre los lotes
        // efectivamente despachados. Se conserva el detalle completo por lote.
        foreach ($order->details as $detail) {
            $lotes = $lotesDespachadosPorDetalle->get($detail->id, collect())->values();
            $fechas = $lotes->pluck('fecha_vencimiento')->filter()->sort()->values();
            $detail->lotes_despachados = $lotes;
            $detail->fecha_vencimiento_reporte = $fechas->isNotEmpty()
                ? $fechas->last()
                : $detail->fecha_vencimiento;
        }

        return view('orders.edit', compact(
            'order', 'products', 'cajasInventario',
            'separadoresInventario', 'suministrosDetalle',
            'lotesDespachadosPorDetalle'
        ));
    }

    if (in_array($tipo, ['LOCAL', 'ENCOMIENDA'], true)) {
        // Existencias reales por lote y ubicación para mostrar la ruta FEFO
        // en la vista local. Esta consulta es informativa: no reserva ni
        // descuenta inventario.
        $productIds = $order->details
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values();

        $fefoPorDetalle = collect();

        if ($productIds->isNotEmpty()) {
            $stocks = DB::table('almacen_existencias as ae')
                ->leftJoin('almacen_ubicaciones as au', 'au.id', '=', 'ae.ubicacion_id')
                ->whereIn('ae.product_id', $productIds)
                ->where('ae.cantidad', '>', 0)
                ->orderByRaw('CASE WHEN ae.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
                ->orderBy('ae.fecha_vencimiento')
                ->orderBy('ae.id')
                ->select([
                    'ae.id', 'ae.product_id', 'ae.ubicacion_id', 'ae.lote',
                    'ae.fecha_vencimiento', 'ae.cantidad',
                    'au.nivel', 'au.tipo', 'au.fila', 'au.espacio', 'au.slot',
                ])
                ->get();

            $reservationsByStock = DB::table('order_stock_reservations')
                ->whereIn('almacen_existencia_id', $stocks->pluck('id'))
                ->where('estado', 'ACTIVA')
                ->select('almacen_existencia_id', DB::raw('SUM(cantidad) as total_reservado'))
                ->groupBy('almacen_existencia_id')
                ->pluck('total_reservado', 'almacen_existencia_id');

            $ownReservationsByStock = DB::table('order_stock_reservations')
                ->where('order_id', $order->id)
                ->whereIn('almacen_existencia_id', $stocks->pluck('id'))
                ->where('estado', 'ACTIVA')
                ->select('almacen_existencia_id', DB::raw('SUM(cantidad) as total_reservado'))
                ->groupBy('almacen_existencia_id')
                ->pluck('total_reservado', 'almacen_existencia_id');

            $stocksByProduct = $stocks->map(function ($stock) use ($reservationsByStock, $ownReservationsByStock) {
                $physical = (float) $stock->cantidad;
                $reservedAll = (float) ($reservationsByStock[$stock->id] ?? 0);
                $reservedOrder = (float) ($ownReservationsByStock[$stock->id] ?? 0);
                $stock->cantidad_reservada = $reservedAll;
                $stock->cantidad_reservada_pedido = $reservedOrder;
                $stock->cantidad_disponible = max(0, $physical - $reservedAll);
                $stock->ubicacion_etiqueta = collect([
                    $stock->nivel,
                    $stock->tipo,
                    $stock->fila,
                    $stock->espacio,
                    $stock->slot,
                ])->filter(fn ($part) => $part !== null && trim((string) $part) !== '')
                  ->implode(' · ');
                if ($stock->ubicacion_etiqueta === '') {
                    $stock->ubicacion_etiqueta = 'Ubicación #' . $stock->ubicacion_id;
                }
                return $stock;
            })->groupBy('product_id');

            foreach ($order->details as $detail) {
                $remaining = max(0, (float) $detail->cantidad_solicitada - (float) ($detail->cantidad_despachada ?? 0));
                $lines = collect();

                foreach ($stocksByProduct->get($detail->product_id, collect()) as $stock) {
                    // Si ya existe reserva del pedido, se muestra como primera
                    // prioridad; de lo contrario, se propone FEFO con stock libre.
                    $ownReserved = (float) $stock->cantidad_reservada_pedido;
                    $take = min($remaining, $ownReserved);
                    if ($take > 0) {
                        $lines->push((object) [
                            'existencia_id' => $stock->id,
                            'ubicacion_id' => $stock->ubicacion_id,
                            'ubicacion' => $stock->ubicacion_etiqueta,
                            'nivel' => $stock->nivel,
                            'lote' => $stock->lote,
                            'fecha_vencimiento' => $stock->fecha_vencimiento,
                            'cantidad_fisica' => (float) $stock->cantidad,
                            'cantidad_disponible' => (float) $stock->cantidad_disponible,
                            'cantidad_reservada_pedido' => $ownReserved,
                            'cantidad_retirar' => $take,
                            'es_reserva' => true,
                        ]);
                        $remaining -= $take;
                    }
                }

                if ($remaining > 0.000001) {
                    foreach ($stocksByProduct->get($detail->product_id, collect()) as $stock) {
                        $available = (float) $stock->cantidad_disponible;
                        if ($available <= 0) continue;
                        $take = min($remaining, $available);
                        $lines->push((object) [
                            'existencia_id' => $stock->id,
                            'ubicacion_id' => $stock->ubicacion_id,
                            'ubicacion' => $stock->ubicacion_etiqueta,
                            'nivel' => $stock->nivel,
                            'lote' => $stock->lote,
                            'fecha_vencimiento' => $stock->fecha_vencimiento,
                            'cantidad_fisica' => (float) $stock->cantidad,
                            'cantidad_disponible' => $available,
                            'cantidad_reservada_pedido' => (float) $stock->cantidad_reservada_pedido,
                            'cantidad_retirar' => $take,
                            'es_reserva' => false,
                        ]);
                        $remaining -= $take;
                        if ($remaining <= 0.000001) break;
                    }
                }

                $fefoPorDetalle->put($detail->id, [
                    'partidas' => $lines,
                    'cantidad_pendiente' => max(0, (float) $detail->cantidad_solicitada - (float) ($detail->cantidad_despachada ?? 0)),
                    'cantidad_asignada' => (float) $lines->sum('cantidad_retirar'),
                    'faltante' => max(0, $remaining),
                ]);
            }
        }

        $vista = $tipo === 'LOCAL' ? 'orders.edit_local' : 'orders.edit_encomienda';

        // Suministros exclusivos de la vista ENCOMIENDA. Se reutiliza el
        // inventario de cajas/separadores y el consumo por detalle existente.
        if ($tipo === 'ENCOMIENDA') {
            $cajasInventario = Caja::where('activo', true)
                ->whereRaw('LOWER(nombre) NOT LIKE ?', ['separador%'])
                ->orderBy('nombre')
                ->get();

            $separadoresInventario = Caja::where('activo', true)
                ->whereRaw('LOWER(nombre) LIKE ?', ['separador%'])
                ->orderBy('nombre')
                ->get();

            $suministrosDetalle = DB::table('order_detail_supplies')
                ->whereIn('order_detail_id', $order->details->pluck('id'))
                ->get()
                ->groupBy('order_detail_id');

            return view($vista, compact(
                'order',
                'products',
                'fefoPorDetalle',
                'cajasInventario',
                'separadoresInventario',
                'suministrosDetalle'
            ));
        }

        return view($vista, compact('order', 'products', 'fefoPorDetalle'));
    }

    if ($tipo == 'EXPORTACION') {

    $order->load([
        'client',
        'details.product',
        'pallets.detalles.product',
        'pallets.detalles.orderDetail',
    ]);

    return view('orders.edit_exportacion', compact('order', 'products'));
    }
}


/** Existencias ubicadas disponibles para asignación manual en pedidos LOCAL, ENCOMIENDA y SUPERMERCADO. */
public function localReservationStocks(OrderDetail $detail)
{
    abort_unless(in_array(strtoupper(trim((string) $detail->order->tipo_orden)), ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO'], true), 404);
    abort_unless(strtolower(trim((string) (auth()->user()->role ?? ''))) === 'admin', 403);

    $stocks = collect();

    $principal = DB::table('almacen_existencias as ae')
        ->leftJoin('almacen_ubicaciones as au', 'au.id', '=', 'ae.ubicacion_id')
        ->where('ae.product_id', $detail->product_id)->where('ae.cantidad', '>', 0)
        ->select('ae.id', 'ae.lote', 'ae.fecha_vencimiento', 'ae.cantidad', 'ae.ubicacion_id',
            'au.nivel', 'au.tipo', 'au.fila', 'au.espacio', 'au.slot')
        ->get()->map(function ($s) {
            $s->almacen_origen = 'PRINCIPAL';
            return $s;
        });
    $stocks = $stocks->concat($principal);

    if (Schema::hasTable('almacen_exterior_existencias')) {
        $exterior = DB::table('almacen_exterior_existencias as ae')
            ->leftJoin('almacen_exterior_ubicaciones as au', 'au.id', '=', 'ae.ubicacion_id')
            // El product_id identifica el producto terminado; no limitar tipo_item
            // a un único literal porque puede variar entre registros existentes.
            ->where('ae.product_id', $detail->product_id)
            ->where('ae.cantidad', '>', 0)
            ->select('ae.id', 'ae.lote', 'ae.fecha_vencimiento', 'ae.cantidad', 'ae.ubicacion_id',
                'au.nivel', 'au.tipo', 'au.fila', 'au.espacio', 'au.slot')
            ->get()->map(function ($s) {
                $s->almacen_origen = 'EXTERIOR';
                return $s;
            });
        $stocks = $stocks->concat($exterior);
    }

    // Solo la parte todavía no retirada inmoviliza disponibilidad física.
    // El picking ya descontó la cantidad retirada, por lo que no debe reservarse dos veces.
    $reserved = DB::table('order_stock_reservations')->where('estado', 'ACTIVA')
        ->select('almacen_origen', 'almacen_existencia_id', 'almacen_exterior_existencia_id')
        ->selectRaw('SUM(GREATEST(cantidad - COALESCE(cantidad_retirada, 0), 0)) AS total')
        ->groupBy('almacen_origen', 'almacen_existencia_id', 'almacen_exterior_existencia_id')->get();
    $own = DB::table('order_stock_reservations')->where('order_detail_id', $detail->id)->where('estado', 'ACTIVA')
        ->select('almacen_origen', 'almacen_existencia_id', 'almacen_exterior_existencia_id')
        ->selectRaw('SUM(GREATEST(cantidad - COALESCE(cantidad_retirada, 0), 0)) AS total')
        ->groupBy('almacen_origen', 'almacen_existencia_id', 'almacen_exterior_existencia_id')->get();

    $keyFor = fn ($origin, $id) => $origin . ':' . $id;
    $reservedMap = $reserved->mapWithKeys(fn ($r) => [$keyFor($r->almacen_origen ?: 'PRINCIPAL', $r->almacen_origen === 'EXTERIOR' ? $r->almacen_exterior_existencia_id : $r->almacen_existencia_id) => (float) $r->total]);
    $ownMap = $own->mapWithKeys(fn ($r) => [$keyFor($r->almacen_origen ?: 'PRINCIPAL', $r->almacen_origen === 'EXTERIOR' ? $r->almacen_exterior_existencia_id : $r->almacen_existencia_id) => (float) $r->total]);
    return response()->json(['stocks' => $stocks->sortBy(fn ($s) => [$s->fecha_vencimiento ? 0 : 1, $s->fecha_vencimiento ?? '9999-12-31', $s->id])->values()->map(function ($s) use ($reservedMap, $ownMap, $keyFor) {
        $origin = $s->almacen_origen;
        $key = $keyFor($origin, $s->id);
        $location = collect([$s->nivel, $s->tipo, $s->fila, $s->espacio, $s->slot])->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->implode(' · ');
        $allUnpicked = (float) ($reservedMap[$key] ?? 0);
        $ownUnpicked = (float) ($ownMap[$key] ?? 0);
        return ['id' => (int) $s->id, 'almacen_origen' => $origin, 'ubicacion_id' => $s->ubicacion_id,
            'ubicacion' => ($origin === 'EXTERIOR' ? 'Exterior · ' : 'Principal · ') . ($location ?: ('Ubicación #' . $s->ubicacion_id)),
            'lote' => $s->lote ?: 'SIN-LOTE', 'fecha_vencimiento' => $s->fecha_vencimiento,
            'cantidad_fisica' => (float) $s->cantidad, 'reservado_pedido' => $ownUnpicked,
            'disponible' => max(0, (float) $s->cantidad - $allUnpicked + $ownUnpicked)];
    })]);
}

/** Guarda la asignación manual de partidas sin descontar inventario. */
public function saveLocalReservations(Request $request, OrderDetail $detail)
{
    abort_unless(in_array(strtoupper(trim((string) $detail->order->tipo_orden)), ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO'], true), 404);
    abort_unless(strtolower(trim((string) (auth()->user()->role ?? ''))) === 'admin', 403);
    $data = $request->validate([
        'partidas' => 'required|array',
        'partidas.*.existencia_id' => 'required|integer',
        'partidas.*.almacen_origen' => 'required|in:PRINCIPAL,EXTERIOR',
        'partidas.*.cantidad' => 'required|numeric|gt:0',
    ]);

    DB::transaction(function () use ($detail, $data) {
        $order = Order::whereKey($detail->order_id)->lockForUpdate()->firstOrFail();
        $line = OrderDetail::whereKey($detail->id)->lockForUpdate()->firstOrFail();
        Product::whereKey($line->product_id)->lockForUpdate()->firstOrFail();

        if (strtoupper(trim((string) $order->tipo_orden)) === 'SUPERMERCADO') {
            if (strtoupper(trim((string) $order->estado)) === 'COMPLETO') {
                throw ValidationException::withMessages(['partidas' => 'No se pueden reasignar lotes de una orden cerrada.']);
            }
            if (!Schema::hasColumn('order_dispatch_details', 'picking_id')) {
                throw ValidationException::withMessages(['partidas' => 'Falta order_dispatch_details.picking_id para mantener la trazabilidad de los retiros.']);
            }

            // Pickings aún no formalizados: se conservan como cantidades ya retiradas.
            $pendingPickings = DB::table('order_reservation_pickings as p')
                ->where('p.order_detail_id', $line->id)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('order_dispatch_details as odd')
                        ->whereColumn('odd.picking_id', 'p.id');
                })
                ->lockForUpdate()
                ->get();
            $pendingPicked = (float) $pendingPickings->sum('cantidad');
            $formallyDispatched = (float) DB::table('order_dispatch_details')
                ->where('order_detail_id', $line->id)
                ->sum('cantidad');
            $remainingToAssign = max(0, (float) $line->cantidad_solicitada - $formallyDispatched - $pendingPicked);

            $reservationPickTotals = $pendingPickings->groupBy('reservation_id')->map(
                fn ($rows) => (float) $rows->sum('cantidad')
            );

            // Mantener trazabilidad de lo que ya salió físicamente. Cada tramo
            // retirado se separa de la reserva pendiente para no inmovilizarlo dos veces.
            foreach ($reservationPickTotals as $reservationId => $pickedForReservation) {
                $reservation = DB::table('order_stock_reservations')
                    ->where('id', $reservationId)
                    ->lockForUpdate()
                    ->first();
                if (!$reservation || $pickedForReservation > (float) $reservation->cantidad + 0.000001) {
                    throw ValidationException::withMessages(['partidas' => "El picking de la reserva {$reservationId} no coincide con su asignación."]);
                }
                DB::table('order_stock_reservations')->where('id', $reservationId)->update([
                    'cantidad' => $pickedForReservation,
                    'cantidad_retirada' => $pickedForReservation,
                    'estado' => 'CONSUMIDA',
                    'consumed_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Liberar únicamente asignaciones que todavía no tienen retiros.
            DB::table('order_stock_reservations')
                ->where('order_detail_id', $line->id)
                ->where('estado', 'ACTIVA')
                ->where(function ($query) {
                    $query->whereNull('cantidad_retirada')
                        ->orWhere('cantidad_retirada', '<=', 0);
                })
                ->update([
                    'estado' => 'LIBERADA',
                    'released_at' => now(),
                    'updated_at' => now(),
                ]);

            $totalNewAssignments = 0.0;
            $seen = [];
            foreach ($data['partidas'] as $part) {
                $id = (int) $part['existencia_id'];
                $qty = (float) $part['cantidad'];
                $origin = strtoupper((string) $part['almacen_origen']);
                $key = $origin . ':' . $id;
                if (isset($seen[$key])) {
                    throw ValidationException::withMessages(['partidas' => 'No repitas una misma partida; suma su cantidad en una sola línea.']);
                }
                $seen[$key] = true;

                $table = $origin === 'EXTERIOR' ? 'almacen_exterior_existencias' : 'almacen_existencias';
                $stock = DB::table($table)
                    ->where('id', $id)
                    ->where('product_id', $line->product_id)
                    ->lockForUpdate()
                    ->first();
                if (!$stock) {
                    throw ValidationException::withMessages(['partidas' => 'Una partida seleccionada no corresponde al producto de esta línea.']);
                }

                $reservedQuery = DB::table('order_stock_reservations')
                    ->where('estado', 'ACTIVA')
                    ->whereRaw("COALESCE(almacen_origen, 'PRINCIPAL') = ?", [$origin]);
                $reservedQuery = $origin === 'EXTERIOR'
                    ? $reservedQuery->where('almacen_exterior_existencia_id', $id)
                    : $reservedQuery->where('almacen_existencia_id', $id);
                $reservedOther = (float) $reservedQuery
                    ->selectRaw('COALESCE(SUM(GREATEST(cantidad - COALESCE(cantidad_retirada, 0), 0)), 0) AS total')
                    ->value('total');

                if ($qty > (float) $stock->cantidad - $reservedOther + 0.000001) {
                    throw ValidationException::withMessages(['partidas' => 'La cantidad solicitada supera el stock físico libre de una de las partidas.']);
                }

                DB::table('order_stock_reservations')->insert([
                    'order_id' => $order->id,
                    'order_detail_id' => $line->id,
                    'almacen_existencia_id' => $origin === 'PRINCIPAL' ? $id : null,
                    'almacen_exterior_existencia_id' => $origin === 'EXTERIOR' ? $id : null,
                    'almacen_origen' => $origin,
                    'cantidad' => $qty,
                    'cantidad_retirada' => 0,
                    'estado' => 'ACTIVA',
                    'reserved_by' => auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $totalNewAssignments += $qty;
            }

            if ($totalNewAssignments > $remainingToAssign + 0.000001) {
                throw ValidationException::withMessages([
                    'partidas' => 'La asignación nueva supera la cantidad pendiente después de considerar los retiros Mobile ya registrados.',
                ]);
            }

            return;
        }

        $picked = (float) DB::table('order_reservation_pickings')->where('order_detail_id', $line->id)->sum('cantidad');
        $requested = (float) ($line->cantidad_solicitada ?? 0);
        if ($picked > $requested + 0.000001) throw ValidationException::withMessages(['partidas' => 'Los retiros registrados superan la cantidad solicitada.']);

        $active = DB::table('order_stock_reservations')->where('order_detail_id', $line->id)->where('estado', 'ACTIVA')->lockForUpdate()->get();
        if ($active->contains(fn ($r) => (float) ($r->cantidad_retirada ?? 0) > 0)) {
            throw ValidationException::withMessages(['partidas' => 'Esta línea tiene retiros registrados. No se pueden reemplazar sus reservas desde aquí.']);
        }
        DB::table('order_stock_reservations')->where('order_detail_id', $line->id)->where('estado', 'ACTIVA')->update(['estado' => 'LIBERADA', 'released_at' => now(), 'updated_at' => now()]);

        $seen = []; $total = 0.0;
        foreach ($data['partidas'] as $part) {
            $id = (int) $part['existencia_id']; $qty = (float) $part['cantidad']; $origin = $part['almacen_origen'];
            $key = $origin . ':' . $id;
            if (isset($seen[$key])) throw ValidationException::withMessages(['partidas' => 'No repitas una misma partida; suma su cantidad en una sola línea.']);
            $seen[$key] = true;
            $table = $origin === 'EXTERIOR' ? 'almacen_exterior_existencias' : 'almacen_existencias';
            $stock = DB::table($table)->where('id', $id)->where('product_id', $line->product_id)->lockForUpdate()->first();
            if (!$stock) throw ValidationException::withMessages(['partidas' => 'Una partida seleccionada no corresponde al producto de esta línea.']);
            $query = DB::table('order_stock_reservations')->where('almacen_origen', $origin)->where('estado', 'ACTIVA');
            $query = $origin === 'EXTERIOR' ? $query->where('almacen_exterior_existencia_id', $id) : $query->where('almacen_existencia_id', $id);
            $reserved = (float) $query->sum('cantidad');
            if ($qty > (float) $stock->cantidad - $reserved + 0.000001) throw ValidationException::withMessages(['partidas' => 'La cantidad solicitada supera el stock libre de una de las partidas.']);
            DB::table('order_stock_reservations')->insert([
                'order_id' => $order->id, 'order_detail_id' => $line->id,
                'almacen_existencia_id' => $origin === 'PRINCIPAL' ? $id : null,
                'almacen_exterior_existencia_id' => $origin === 'EXTERIOR' ? $id : null,
                'almacen_origen' => $origin, 'cantidad' => $qty, 'cantidad_retirada' => 0,
                'estado' => 'ACTIVA', 'reserved_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $total += $qty;
        }
        $pending = max(0, $requested - $picked);
        if ($total > $pending + 0.000001) throw ValidationException::withMessages(['partidas' => 'La suma asignada supera la cantidad pendiente de retiro.']);
    }, 3);
    return response()->json(['success' => true, 'message' => 'Asignación manual guardada. El inventario no ha sido descontado.']);
}

public function updateDetail(Request $request, OrderDetail $detail)
{
    // En supermercados, la edición queda reservada al perfil admin.
    $esSupermercado = strtoupper(trim((string) $detail->order->tipo_orden)) === 'SUPERMERCADO';
    abort_unless(!$esSupermercado || strtolower(trim((string) auth()->user()->role)) === 'admin', 403);

    $validated = $request->validate([
        'cantidad_solicitada' => 'required|numeric|min:0',
        // Compatibilidad con formularios existentes; no modifica el despacho físico.
        'cantidad_despachada' => 'sometimes|numeric|min:0',
        'precio_unitario' => 'required|numeric|min:0',
        'caja_id' => 'nullable|integer|exists:cajas,id',
        'caja_cantidad' => 'nullable|integer|min:1|required_with:caja_id',
        'separadores' => 'nullable|array',
        'separadores.*.caja_id' => 'required|integer|exists:cajas,id',
        'separadores.*.cantidad' => 'required|integer|min:1',
        'paleta' => 'nullable|string|max:100',
        'lote' => 'nullable|string|max:100',
        'fecha_produccion' => 'nullable|date',
        'fecha_vencimiento' => 'nullable|date',
        'nivel' => 'nullable|string|max:100',
        'ubicacion' => 'nullable|string|max:100',
    ]);

    $cantidadSolicitada = (float) $validated['cantidad_solicitada'];

    // La cantidad despachada solo cambia al confirmar la salida física.
    $cantidadDespachada = (float) $detail->cantidad_despachada;

    if ($cantidadSolicitada < $cantidadDespachada) {
        throw ValidationException::withMessages([
            'cantidad_solicitada' => 'La cantidad solicitada no puede ser menor que la cantidad ya despachada (' . $cantidadDespachada . ').',
        ]);
    }

    $precio = (float) $validated['precio_unitario'];
    $subtotal = $cantidadDespachada * $precio;
    $estado = $cantidadDespachada <= 0 ? 'INCOMPLETO'
        : ($cantidadDespachada < $cantidadSolicitada ? 'PARCIAL' : 'COMPLETO');

    $updateData = [
        'cantidad_solicitada' => $cantidadSolicitada,
        'cantidad_despachada' => $cantidadDespachada,
        'precio_unitario' => $precio,
        'estado_item' => $estado,
        'subtotal' => $subtotal,
    ];
    foreach (['paleta', 'lote', 'fecha_produccion', 'fecha_vencimiento', 'nivel', 'ubicacion'] as $campo) {
        if (array_key_exists($campo, $validated)) {
            $updateData[$campo] = $validated[$campo];
        }
    }

    if (array_key_exists('paleta', $updateData)) {
        $nuevaPaleta = strtoupper(trim((string) $updateData['paleta']));
        $paletaActual = strtoupper(trim((string) $detail->paleta));
        if ($nuevaPaleta !== '' && $nuevaPaleta !== $paletaActual) {
            $countActual = $detail->order->details()
                ->where('id', '!=', $detail->id)
                ->whereRaw('UPPER(paleta) = ?', [$nuevaPaleta])
                ->count();
            if ($countActual >= 10) {
                return back()->with('error', "⚠️ La paleta {$nuevaPaleta} ya tiene {$countActual} ítems (máximo 10). No se pueden agregar más productos a esta paleta.");
            }
        }
        $updateData['paleta'] = $nuevaPaleta;
    }

    // Preparar el consumo nuevo. Los separadores pueden repetirse en el formulario;
    // se agrupan por registro para mantener una sola línea de inventario por item.
    $nuevoConsumo = [];
    if (!empty($validated['caja_id'])) {
        $id = (int) $validated['caja_id'];
        $nuevoConsumo['CAJA:' . $id] = [
            'caja_id' => $id,
            'tipo_material' => 'CAJA',
            'cantidad' => (int) $validated['caja_cantidad'],
        ];
    }
    foreach (($validated['separadores'] ?? []) as $fila) {
        $id = (int) $fila['caja_id'];
        $key = 'SEPARADOR:' . $id;
        if (!isset($nuevoConsumo[$key])) {
            $nuevoConsumo[$key] = [
                'caja_id' => $id,
                'tipo_material' => 'SEPARADOR',
                'cantidad' => 0,
            ];
        }
        $nuevoConsumo[$key]['cantidad'] += (int) $fila['cantidad'];
    }

    DB::transaction(function () use (
        $detail, $updateData, $cantidadDespachada, $nuevoConsumo, $estado
    ) {
        // Este método edita datos comerciales y suministros, no realiza movimientos
        // de producto terminado. El stock se modifica al confirmar el despacho físico
        // mediante OrderPreparationController::confirmDispatch().

        // Consumo previamente registrado para este producto de la orden.
        $anteriores = DB::table('order_detail_supplies')
            ->where('order_detail_id', $detail->id)
            ->lockForUpdate()
            ->get()
            ->keyBy(fn ($row) => $row->tipo_material . ':' . $row->caja_id);

        $keys = array_unique(array_merge($anteriores->keys()->all(), array_keys($nuevoConsumo)));
        foreach ($keys as $key) {
            $anterior = $anteriores->get($key);
            $nuevo = $nuevoConsumo[$key] ?? null;
            $cajaId = (int) ($nuevo['caja_id'] ?? $anterior->caja_id);
            $tipoMaterial = $nuevo['tipo_material'] ?? $anterior->tipo_material;
            $cantidadAntes = (int) ($anterior->cantidad ?? 0);
            $cantidadNueva = (int) ($nuevo['cantidad'] ?? 0);
            $diferencia = $cantidadNueva - $cantidadAntes;

            if ($diferencia !== 0) {
                $material = Caja::whereKey($cajaId)->lockForUpdate()->firstOrFail();
                if (!$material->activo) {
                    throw ValidationException::withMessages(['suministros' => "El material {$material->nombre} está inactivo."]);
                }
                if ($diferencia > 0 && (float) $material->stock_actual < $diferencia) {
                    throw ValidationException::withMessages([
                        'suministros' => "Stock insuficiente de {$material->nombre}. Disponible: {$material->stock_actual}; requerido adicional: {$diferencia}.",
                    ]);
                }

                $nuevoSaldo = (float) $material->stock_actual - $diferencia;
                CajaMovement::create([
                    'caja_id' => $material->id,
                    'tipo' => $diferencia > 0 ? 'SALIDA' : 'ENTRADA',
                    'cantidad' => abs($diferencia),
                    'motivo' => strtoupper(trim((string) $detail->order->tipo_orden)) === 'ENCOMIENDA'
                        ? 'Consumo de suministros - Encomienda'
                        : (strtoupper(trim((string) $detail->order->tipo_orden)) === 'LOCAL'
                            ? 'Consumo de suministros - Local'
                            : 'Despacho supermercado'),
                    'referencia' => 'Orden ' . $detail->order_id . ' / Detalle ' . $detail->id . ' / ' . $tipoMaterial,
                    'saldo_post' => $nuevoSaldo,
                ]);
                $material->stock_actual = $nuevoSaldo;
                $material->save();
            }

            if ($cantidadNueva > 0) {
                DB::table('order_detail_supplies')->updateOrInsert(
                    ['order_detail_id' => $detail->id, 'caja_id' => $cajaId, 'tipo_material' => $tipoMaterial],
                    ['cantidad' => $cantidadNueva, 'updated_at' => now(), 'created_at' => $anterior->created_at ?? now()]
                );
            } elseif ($anterior) {
                DB::table('order_detail_supplies')->where('id', $anterior->id)->delete();
            }
        }

        $detail->update($updateData);

        $order = $detail->order;
        $order->subtotal = $order->details()->sum('subtotal');
        $order->igv = round($order->subtotal * 0.18, 2);
        $order->total = $order->subtotal + $order->igv;
        $items = $order->details()->get();
        if ($order->tipo_orden != 'ENCOMIENDA') {
            $totalSolicitado = $items->sum('cantidad_solicitada');
            $totalDespachado = $items->sum('cantidad_despachada');
            if ($totalDespachado <= 0) $order->estado = 'INCOMPLETO';
            elseif ($totalDespachado >= $totalSolicitado) $order->estado = 'COMPLETO';
            else $order->estado = 'PARCIAL';
        }
        $order->save();
    });

    if ($request->expectsJson()) {
        return response()->json(['success' => true, 'estado' => $estado]);
    }
    return back()->with('success', 'Detalle y suministros actualizados correctamente.');
}

    public function destroyDetail(OrderDetail $detail)
{
    $orderId = $detail->order_id;

    try {
        DB::transaction(function () use ($detail, $orderId) {
            // Mantener el mismo orden de bloqueos que el flujo de reservas:
            // primero pedido y luego detalle.
            $order = Order::whereKey($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedDetail = OrderDetail::whereKey($detail->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Un detalle con despacho físico forma parte de la trazabilidad
            // y no debe eliminarse.
            if ((float) $lockedDetail->cantidad_despachada > 0) {
                throw ValidationException::withMessages([
                    'detalle' => 'No se puede eliminar este producto porque ya registra cantidad despachada. Corrige el pedido mediante un proceso de devolución o ajuste.',
                ]);
            }

            // Las reservas, incluso liberadas o consumidas, conservan historial
            // y tienen FK hacia el detalle. Por seguridad no se elimina el detalle.
            $tieneReservas = DB::table('order_stock_reservations')
                ->where('order_detail_id', $lockedDetail->id)
                ->exists();

            if ($tieneReservas) {
                throw ValidationException::withMessages([
                    'detalle' => 'No se puede eliminar este producto porque tiene historial de reservas FEFO. Conserva el detalle para mantener la trazabilidad.',
                ]);
            }

            // Verificación adicional de movimientos de despacho asociados.
            $tieneDespachos = DB::table('order_dispatch_details')
                ->where('order_detail_id', $lockedDetail->id)
                ->exists();

            if ($tieneDespachos) {
                throw ValidationException::withMessages([
                    'detalle' => 'No se puede eliminar este producto porque tiene movimientos de despacho registrados.',
                ]);
            }

            $consumos = DB::table('order_detail_supplies')
                ->where('order_detail_id', $lockedDetail->id)
                ->lockForUpdate()
                ->get();

            foreach ($consumos as $consumo) {
                $material = Caja::whereKey($consumo->caja_id)
                    ->lockForUpdate()
                    ->first();

                if (!$material) {
                    continue;
                }

                $nuevoSaldo = (float) $material->stock_actual
                    + (float) $consumo->cantidad;

                CajaMovement::create([
                    'caja_id' => $material->id,
                    'tipo' => 'ENTRADA',
                    'cantidad' => $consumo->cantidad,
                    'motivo' => 'Devolución por eliminación de detalle',
                    'referencia' => 'Orden ' . $order->id
                        . ' / Detalle ' . $lockedDetail->id
                        . ' / ' . $consumo->tipo_material,
                    'saldo_post' => $nuevoSaldo,
                ]);

                $material->stock_actual = $nuevoSaldo;
                $material->save();
            }

            $lockedDetail->delete();

            $order->subtotal = $order->details()->sum('subtotal');
            $order->igv = round($order->subtotal * 0.18, 2);
            $order->total = $order->subtotal + $order->igv;

            $items = $order->details()->get();

            if ($items->isEmpty()) {
                $order->estado = 'INCOMPLETO';
            } elseif ($items->every(fn ($item) => $item->estado_item === 'COMPLETO')) {
                $order->estado = 'COMPLETO';
            } elseif ($items->contains(fn ($item) => $item->estado_item === 'PARCIAL')) {
                $order->estado = 'PARCIAL';
            } else {
                $order->estado = 'INCOMPLETO';
            }

            $order->save();
        }, 3);
    } catch (ValidationException $exception) {
        throw $exception;
    }

    return back()->with(
        'success',
        'Producto eliminado y suministros devueltos al inventario.'
    );
}

    public function importCsv(
    Request $request,
    Order $order
)
{
    $request->validate([
        'archivo' => 'required|file|mimes:csv,txt'
    ]);

    $file = fopen(
        $request->file('archivo')->getRealPath(),
        'r'
    );

    $fila = 0;

    while (($data = fgetcsv($file, 1000, ',')) !== false) {

        $fila++;

        if ($fila == 1) {
            continue;
        }

        $sku = trim($data[0]);
        $cantidad = (float)$data[1];
        $precio = (float)$data[2];

        $product = Product::where(
            'sku',
            $sku
        )->first();

        if (!$product) {
            continue;
        }

        OrderDetail::create([

            'order_id' => $order->id,

            'product_id' => $product->id,

            'cantidad_solicitada' => $cantidad,

            'cantidad_despachada' => 0,

            'precio_unitario' => $precio,

            'subtotal' =>
                $cantidad * $precio,

            'estado_item' =>
                'INCOMPLETO',
        ]);
    }

    fclose($file);

    $order->subtotal =
        $order->details()->sum('subtotal');

    $order->igv =
        round($order->subtotal * 0.18, 2);

    $order->total =
        $order->subtotal +
        $order->igv;

    $order->save();

    return back()->with(
        'success',
        'Pedido importado correctamente'
    );
}
/**
 * Importador de pedidos LOCAL desde PDF.
 * Requiere smalot/pdfparser: composer require smalot/pdfparser
 */
public function importPdf()
{
    return view('orders.import_pdf');
}

public function previewPdf(Request $request)
{
    $request->validate([
        'archivo' => ['required', 'file', 'mimes:pdf', 'max:20480'],
    ]);

    if (!class_exists(\Smalot\PdfParser\Parser::class)) {
        return back()->withErrors([
            'archivo' => 'Falta instalar el lector PDF. Ejecuta: composer require smalot/pdfparser',
        ]);
    }

    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($request->file('archivo')->getRealPath());
        $texto = $pdf->getText();
    } catch (\Throwable $e) {
        return back()->withErrors(['archivo' => 'No se pudo leer el PDF. Verifica que sea un PDF válido y legible.']);
    }

    // Normalizar el texto extraído. El lector PDF puede cambiar saltos de línea,
    // por lo que la extracción de productos no depende de una fila física por producto.
    $normalizado = str_replace(["\r", "\t", "\xc2\xa0"], ["\n", ' ', ' '], $texto);
    $datos = [
        'numero_orden' => null,
        'fecha_pedido' => null,
        'fecha_entrega' => null,
        'order_interna' => null,
        'ruc_cliente' => null,
        'productos' => [],
    ];

    // Cabecera: tolerar espacios y saltos de línea entre etiqueta y valor.
    if (preg_match('/ORDEN\s+DE\s+PEDIDO\s*[:#\-]?\s*([\d\- ]{5,})/iu', $normalizado, $m)) {
        $datos['numero_orden'] = trim(preg_replace('/\s+/', ' ', $m[1]));
    }
    // La fecha del pedido aparece como "Fecha :10/12/2026" en el texto de Smalot.
    // Permitir espacios o saltos de línea entre la etiqueta, los dos puntos y el valor.
    if (preg_match('/\\bFecha\\s*:\\s*(\\d{2}[\\/\\-]\\d{2}[\\/\\-]\\d{4})/iu', $normalizado, $m)) {
        $datos['fecha_pedido'] = $this->fechaImportacionLocal(str_replace('-', '/', $m[1]));
    }

    // La fecha de entrega puede aparecer separada de la etiqueta por saltos de línea.
    if (preg_match('/F\\.?\\s*Entrega\\b[\\s\\S]{0,100}?(\\d{2}[\\/\\-]\\d{2}[\\/\\-]\\d{4})/iu', $normalizado, $m)) {
        $datos['fecha_entrega'] = $this->fechaImportacionLocal(str_replace('-', '/', $m[1]));
    }

    // Hay dos RUC en el documento: el de cabecera y el del cliente.
    // El RUC del cliente es el último RUC de 11 dígitos antes de Nro. Interno.
    $bloqueCabecera = preg_split('/Nro\\.?\\s*Interno/iu', $normalizado)[0] ?? $normalizado;
    preg_match_all('/(?<!\\d)(\\d{11})(?!\\d)/u', $bloqueCabecera, $rucs);
    if (!empty($rucs[1])) {
        $datos['ruc_cliente'] = end($rucs[1]);
    }
    if (preg_match('/Nro\.?\s*Interno\s*:?\s*([A-Z0-9\-]+)/iu', $normalizado, $m)) {
        $datos['order_interna'] = trim($m[1]);
    }

    // En el PDF LOCAL de Valle Fértil, Smalot concatena las columnas
    // de cada renglón en este orden:
    // TOTAL + VALOR VENTA + CÓDIGO + UND + CANT. + N° ÍTEM + DESCRIPCIÓN.
    // Ejemplo: 36.006.000230PPUND6.0001 Pasta de Aji Panca x 227 g.
    $lineas = preg_split('/\R/u', $normalizado);
    $patronFilaCompacta = '/^\s*'
        . '(\d{1,6}[.,]\d{2})'                 // total de línea
        . '(\d{1,6}[.,]\d{3})'                 // valor unitario
        . '([A-Z0-9][A-Z0-9._\/-]*)'           // código
        . '([A-Z]{2,5})'                       // unidad
        . '(\d{1,6}[.,]\d{3})'                 // cantidad
        . '(\d{1,3})'                          // número de ítem
        . '\s*(.+?)\s*$/iu';                   // descripción

    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea === '' || !preg_match($patronFilaCompacta, $linea, $m)) {
            continue;
        }

        $total = $this->numeroImportacionLocal($m[1]);
        $precio = $this->numeroImportacionLocal($m[2]);
        $codigo = trim($m[3]);
        $cantidad = $this->numeroImportacionLocal($m[5]);
        $numeroItem = (int) $m[6];
        $descripcion = trim($m[7]);

        if ($numeroItem < 1 || $cantidad <= 0 || $precio < 0 || $descripcion === '') {
            continue;
        }

        // Mantener la búsqueda original: SKU, código de barras,
        // código de caja y, como último recurso, coincidencia por nombre.
        $codigoNormalizado = strtoupper(trim($codigo));
        $producto = null;
        $coincidencia = null;
        $confianza = 0;

        if ($codigoNormalizado !== '') {
            $producto = Product::whereRaw(
                'UPPER(TRIM(sku)) = ?',
                [$codigoNormalizado]
            )->first();

            if ($producto) {
                $coincidencia = 'sku';
            }
        }

        if (!$producto && $codigoNormalizado !== '') {
            $producto = Product::whereRaw(
                'UPPER(TRIM(barcode)) = ?',
                [$codigoNormalizado]
            )->first();

            if ($producto) {
                $coincidencia = 'barcode';
            }
        }

        if (!$producto && $codigoNormalizado !== '') {
            $producto = Product::whereRaw(
                'UPPER(TRIM(box_barcode)) = ?',
                [$codigoNormalizado]
            )->first();

            if ($producto) {
                $coincidencia = 'box_barcode';
            }
        }

        // Si el código no coincide, intentar encontrar el producto por nombre.
        if (!$producto) {
            $nombrePdf = $this->normalizarProducto($descripcion);

            preg_match_all(
                '/(\d+(?:\.\d+)?)\s*g\b/i',
                $descripcion,
                $pesosPdf
            );

            $pesoPdf = !empty($pesosPdf[1])
                ? end($pesosPdf[1])
                : null;

            $palabras = preg_split('/\s+/', $nombrePdf);
            $palabras = array_values(array_filter(
                $palabras,
                fn ($palabra) => mb_strlen($palabra) >= 4
            ));

            $candidatos = Product::query()
                ->where('activo', true)
                ->where(function ($query) use ($palabras) {
                    foreach (array_slice($palabras, 0, 3) as $palabra) {
                        $query->where('nombre', 'ILIKE', '%' . $palabra . '%');
                    }
                })
                ->get();

            $mejorProducto = null;
            $mejorPuntaje = 0;

            foreach ($candidatos as $candidato) {
                $nombreDb = $this->normalizarProducto($candidato->nombre);

                similar_text($nombrePdf, $nombreDb, $similitud);
                $puntaje = $similitud;

                if ($pesoPdf) {
                    preg_match_all(
                        '/(\d+(?:\.\d+)?)\s*g\b/i',
                        $candidato->nombre,
                        $pesosDb
                    );

                    foreach (($pesosDb[1] ?? []) as $pesoDb) {
                        if ((float) $pesoDb === (float) $pesoPdf) {
                            $puntaje += 25;
                            break;
                        }
                    }
                }

                if ($puntaje > $mejorPuntaje) {
                    $mejorPuntaje = $puntaje;
                    $mejorProducto = $candidato;
                }
            }

            // Mantener el umbral de confianza del importador anterior.
            if ($mejorProducto && $mejorPuntaje >= 85) {
                $producto = $mejorProducto;
                $coincidencia = 'nombre';
                $confianza = round(min($mejorPuntaje, 100), 2);
            }
        }

        $datos['productos'][] = [
            'codigo' => $codigo,
            'descripcion' => $descripcion,
            'cantidad' => $cantidad,
            'unidad' => strtoupper($m[4]),
            'precio_unitario' => $precio,
            'total_pdf' => $total,
            'product_id' => $producto?->id,
            'encontrado' => (bool) $producto,
            'coincidencia' => $producto ? ($coincidencia ?? 'codigo') : null,
            'confianza' => $producto ? ($confianza ?: 100) : 0,
            'nombre_distan' => $producto?->nombre,
            'sku_distan' => $producto?->sku,
        ];
    }

    // Diagnóstico visible en Render > Logs. Se registra también cuando falta
    // un campo para identificar con precisión qué parte no reconoció el PDF.
    \Log::warning('DIAGNOSTICO PDF LOCAL', [
        'fecha_pedido' => $datos['fecha_pedido'],
        'fecha_entrega' => $datos['fecha_entrega'],
        'ruc_cliente' => $datos['ruc_cliente'],
        'order_interna' => $datos['order_interna'],
        'productos_detectados' => count($datos['productos']),
        'longitud_texto' => mb_strlen($normalizado),
        'texto_extraido' => mb_substr($normalizado, 0, 12000),
    ]);

    $faltantes = [];
    if (!$datos['fecha_pedido']) $faltantes[] = 'fecha';
    if (!$datos['ruc_cliente']) $faltantes[] = 'RUC';
    if (count($datos['productos']) === 0) $faltantes[] = 'productos';

    if (!empty($faltantes)) {
        return back()->withErrors([
            'archivo' => 'No se pudo reconocer: ' . implode(', ', $faltantes) . '. Revisa el diagnóstico PDF LOCAL en Render > Logs.',
        ]);
    }

    $client = Client::where('ruc', $datos['ruc_cliente'])->first();
    return view('orders.import_pdf_preview', compact('datos', 'client'));
}

public function showImportPdfPreview()
{
    return redirect()->route('orders.importPdf');
}

public function buscarProductoImportacion(Request $request)
{
    $q = trim((string) $request->query('q', ''));
    if ($q === '') return response()->json([]);

    $productos = Product::query()
        ->where('activo', true)
        ->where(function ($query) use ($q) {
            $query->where('nombre', 'ilike', "%{$q}%")
                ->orWhere('sku', 'ilike', "%{$q}%")
                ->orWhere('barcode', 'ilike', "%{$q}%")
                ->orWhere('box_barcode', 'ilike', "%{$q}%");
        })
        ->orderBy('nombre')
        ->limit(20)
        ->get(['id', 'nombre', 'sku', 'barcode', 'box_barcode']);

    return response()->json($productos);
}

public function storeImportPdf(Request $request)
{
    $data = $request->validate([
        'client_id' => ['required', 'exists:clients,id'],
        'fecha_pedido' => ['required', 'date'],
        'fecha_entrega' => ['nullable', 'date'],
        'order_interna' => ['nullable', 'string', 'max:255'],
        'productos' => ['required', 'array', 'min:1'],
        'productos.*.product_id' => ['required', 'exists:products,id'],
        'productos.*.cantidad' => ['required', 'numeric', 'gt:0'],
        'productos.*.precio_unitario' => ['required', 'numeric', 'gte:0'],
    ]);

    $order = DB::transaction(function () use ($data) {
        $lastOrder = ((int) Order::max('id')) + 1;
        $order = Order::create([
            'numero_orden' => 'ORD-' . str_pad((string) $lastOrder, 6, '0', STR_PAD_LEFT),
            'client_id' => $data['client_id'],
            'tipo_orden' => 'LOCAL',
            'fecha_pedido' => $data['fecha_pedido'],
            'fecha_entrega' => $data['fecha_entrega'] ?? null,
            'order_interna' => $data['order_interna'] ?? null,
            'estado' => 'INCOMPLETO',
            'observaciones' => 'Importado desde PDF de pedido local.',
            'subtotal' => 0,
            'igv' => 0,
            'total' => 0,
        ]);

        foreach ($data['productos'] as $item) {
            $cantidad = (float) $item['cantidad'];
            $precio = (float) $item['precio_unitario'];
            OrderDetail::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'cantidad_solicitada' => $cantidad,
                'cantidad_despachada' => 0,
                'precio_unitario' => $precio,
                'subtotal' => round($cantidad * $precio, 2),
                'estado_item' => 'INCOMPLETO',
            ]);
        }

        $subtotal = (float) $order->details()->sum('subtotal');
        $igv = round($subtotal * 0.18, 2);
        $order->update([
            'subtotal' => $subtotal,
            'igv' => $igv,
            'total' => round($subtotal + $igv, 2),
        ]);

        return $order;
    });

    return redirect()->route('orders.edit', $order)
        ->with('success', 'Pedido LOCAL importado correctamente desde el PDF.');
}


private function normalizarProducto(?string $nombre): string
{
    $nombre = mb_strtolower(trim((string) $nombre), 'UTF-8');

    // Quitar tildes para comparar "Ají" con "Aji", etc.
    $normalizado = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nombre);
    if ($normalizado !== false) {
        $nombre = $normalizado;
    }

    // Unificar signos, unidades y espacios para la comparación de nombres.
    $nombre = preg_replace('/[^a-z0-9]+/i', ' ', $nombre);
    return trim(preg_replace('/\s+/', ' ', $nombre));
}

private function fechaImportacionLocal(?string $fecha): ?string
{
    if (!$fecha) return null;
    try { return \Carbon\Carbon::createFromFormat('d/m/Y', $fecha)->format('Y-m-d'); }
    catch (\Throwable $e) { return null; }
}

private function numeroImportacionLocal(string $valor): float
{
    $valor = trim($valor);
    // Los PDF de Valle Fértil usan punto decimal y coma de miles, si aplica.
    if (str_contains($valor, ',') && str_contains($valor, '.')) {
        $valor = str_replace(',', '', $valor);
    } elseif (str_contains($valor, ',') && !str_contains($valor, '.')) {
        $valor = str_replace(',', '.', $valor);
    }
    return (float) $valor;
}

public function palletPdf(Order $order, $paleta)
{
    $items = $order->details()
        ->where('paleta', $paleta)
        ->with('product')
        ->get();

    $numeroPaleta = preg_replace('/\D/', '', $paleta);
    if (empty($numeroPaleta)) {
        $numeroPaleta = 0;
    }

    $sscc = '50000014373324' . str_pad($numeroPaleta, 4, '0', STR_PAD_LEFT);

    // Código de barras generado en PHP puro (sin dependencias)
    $svg = Code128Generator::generateSvg($sscc, 2, 80);
    $barcode = 'data:image/svg+xml;base64,' . base64_encode($svg);

    $pdf = Pdf::loadView('orders.pdf.pallet', [
        'order'   => $order,
        'items'   => $items,
        'paleta'  => $paleta,
        'sscc'    => $sscc,
        'barcode' => $barcode,
    ]);

    return $pdf->stream("Paleta-{$paleta}.pdf");
}
}
