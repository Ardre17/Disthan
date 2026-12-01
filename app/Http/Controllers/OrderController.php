<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\OrderDetail;
use App\Services\Barcode\Code128Generator;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\Barcode\Ean13Generator;
use App\Services\PedidoPdfParser;
use App\Services\PedidoSpsaPdfParser;

class OrderController extends Controller
{
public function buscarProductoImportacion(Request $request)
{
    $q = trim($request->get('q', ''));

    if (strlen($q) < 2) {
        return response()->json([]);
    }

    $productos = Product::query()
        ->where('activo', true)
        ->where(function ($query) use ($q) {

            $query->where('nombre', 'ILIKE', "%{$q}%")
                ->orWhere('sku', 'ILIKE', "%{$q}%")
                ->orWhere('barcode', 'ILIKE', "%{$q}%")
                ->orWhere('box_barcode', 'ILIKE', "%{$q}%");

        })
        ->orderBy('nombre')
        ->limit(20)
        ->get([
            'id',
            'sku',
            'barcode',
            'box_barcode',
            'nombre',
        ]);

    return response()->json($productos);
}
private function normalizarProducto(?string $nombre): string
{
    if (!$nombre) {
        return '';
    }

    $nombre = mb_strtolower(
        trim($nombre),
        'UTF-8'
    );

    $nombre = iconv(
        'UTF-8',
        'ASCII//TRANSLIT//IGNORE',
        $nombre
    );

    $nombre = preg_replace(
        '/[^a-z0-9]+/',
        ' ',
        $nombre
    );

    $nombre = preg_replace(
        '/\s+/',
        ' ',
        $nombre
    );

    return trim($nombre);
}

public function importPdf()
{
    return view(
        'orders.import_pdf'
    );
}

public function previewPdf(Request $request){
    $request->validate([
        'archivo' => 'required|file|mimes:pdf|max:10240',
    ]);

 
try {

    $parser = app(PedidoPdfParser::class);

    $datos = $parser->parse(
        $request->file('archivo')->getRealPath()
    );

} catch (\Throwable $e) {

    \Log::error('Error al importar pedido local', [
        'mensaje' => $e->getMessage(),
        'archivo' => $e->getFile(),
        'linea' => $e->getLine(),
    ]);

    return back()
        ->withInput()
        ->with(
            'error',
            'No se pudo analizar el PDF: ' . $e->getMessage()
        );
}

    /*
    |--------------------------------------------------------------------------
    | Buscar cliente por RUC
    |--------------------------------------------------------------------------
    */

    $client = null;

    if (!empty($datos['ruc_cliente'])) {

        $client = Client::where(
            'ruc',
            $datos['ruc_cliente']
        )->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Buscar productos
    |--------------------------------------------------------------------------
    */

    foreach ($datos['productos'] as &$item) {

        $codigo = strtoupper(
            trim($item['codigo'] ?? '')
        );

        $product = null;

        /*
        |--------------------------------------------------------------------------
        | 1. SKU
        |--------------------------------------------------------------------------
        */

        if ($codigo !== '') {

            $product = Product::whereRaw(
                'UPPER(TRIM(sku)) = ?',
                [$codigo]
            )->first();
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Código de barras
        |--------------------------------------------------------------------------
        */

        if (!$product && $codigo !== '') {

            $product = Product::whereRaw(
                'UPPER(TRIM(barcode)) = ?',
                [$codigo]
            )->first();
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Código de caja
        |--------------------------------------------------------------------------
        */

        if (!$product && $codigo !== '') {

            $product = Product::whereRaw(
                'UPPER(TRIM(box_barcode)) = ?',
                [$codigo]
            )->first();
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Buscar por nombre
        |--------------------------------------------------------------------------
        */

        $coincidencia = null;
        $confianza = 0;

        if (!$product) {

            $nombrePdf = $this->normalizarProducto(
                $item['descripcion'] ?? ''
            );

            preg_match_all(
                '/(\d+(?:\.\d+)?)\s*g\b/i',
                $item['descripcion'] ?? '',
                $pesosPdf
            );

            $pesoPdf = !empty($pesosPdf[1])
                ? end($pesosPdf[1])
                : null;

            $palabras = preg_split(
                '/\s+/',
                $nombrePdf
            );

            $palabras = array_values(
                array_filter(
                    $palabras,
                    fn($p) => strlen($p) >= 4
                )
            );

            $candidatos = Product::query()
                ->where('activo', true)
                ->where(function ($query) use ($palabras) {

                    foreach (
                        array_slice($palabras, 0, 3)
                        as $palabra
                    ) {

                        $query->where(
                            'nombre',
                            'ILIKE',
                            '%' . $palabra . '%'
                        );
                    }

                })
                ->get();

            $mejorProducto = null;
            $mejorPuntaje = 0;

            foreach ($candidatos as $candidato) {

                $nombreDb = $this->normalizarProducto(
                    $candidato->nombre
                );

                similar_text(
                    $nombrePdf,
                    $nombreDb,
                    $similitud
                );

                $puntaje = $similitud;

                /*
                |--------------------------------------------------------------------------
                | Premiar coincidencia de peso
                |--------------------------------------------------------------------------
                */

                if ($pesoPdf) {

                    preg_match_all(
                        '/(\d+(?:\.\d+)?)\s*g\b/i',
                        $candidato->nombre,
                        $pesosDb
                    );

                    if (!empty($pesosDb[1])) {

                        foreach ($pesosDb[1] as $pesoDb) {

                            if (
                                (float) $pesoDb ===
                                (float) $pesoPdf
                            ) {

                                $puntaje += 25;

                                break;
                            }
                        }
                    }
                }

                if ($puntaje > $mejorPuntaje) {

                    $mejorPuntaje = $puntaje;
                    $mejorProducto = $candidato;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Aceptar coincidencia automática
            |--------------------------------------------------------------------------
            */

            if (
                $mejorProducto &&
                $mejorPuntaje >= 85
            ) {

                $product = $mejorProducto;

                $coincidencia = 'nombre';

                $confianza = round(
                    min($mejorPuntaje, 100),
                    2
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Guardar resultado
        |--------------------------------------------------------------------------
        */

        if ($product) {

            $item['encontrado'] = true;

            $item['product_id'] = $product->id;

            $item['nombre_distan'] =
                $product->nombre;

            $item['sku_distan'] =
                $product->sku;

            $item['coincidencia'] =
                $coincidencia ?? 'codigo';

            $item['confianza'] =
                $confianza ?: 100;

        } else {

            $item['encontrado'] = false;

            $item['product_id'] = null;

            $item['nombre_distan'] = null;

            $item['sku_distan'] = null;

            $item['coincidencia'] = null;

            $item['confianza'] = 0;
        }
    }

    unset($item);

    /*
    |--------------------------------------------------------------------------
    | MOSTRAR DIRECTAMENTE EL PREVIEW
    |--------------------------------------------------------------------------
    */

    unset($item);

/*
|--------------------------------------------------------------------------
| GUARDAR PREVIEW EN SESIÓN
|--------------------------------------------------------------------------
*/
session([
    'import_pdf_preview' => [
        'datos' => $datos,
        'client_id' => $client?->id,
    ],
]);

return redirect()
    ->route('orders.importPdf.preview');
}

public function showImportPdfPreview()
{
    $preview = session('import_pdf_preview');


    if (!$preview) {
        return redirect()
            ->route('orders.importPdf')
            ->with(
                'error',
                'No hay una importación PDF pendiente.'
            );
    }

    $datos = $preview['datos'];

    $client = null;

    if (!empty($preview['client_id'])) {
        $client = Client::find(
            $preview['client_id']
        );
    }

    return view(
        'orders.import_pdf_preview',
        [
            'datos' => $datos,
            'client' => $client,
        ]
    );
}
public function storeImportPdf(Request $request)
{
    /*
    |--------------------------------------------------------------------------
    | NORMALIZAR FECHAS DEL PDF
    |--------------------------------------------------------------------------
    |
    | La vista envía las fechas como dd/mm/YYYY.
    | Laravel/PostgreSQL trabajarán con YYYY-mm-dd.
    |
    */

    if ($request->filled('fecha_pedido')) {
        $fechaPedido = \Carbon\Carbon::createFromFormat(
            'd/m/Y',
            $request->input('fecha_pedido')
        )->format('Y-m-d');

        $request->merge([
            'fecha_pedido' => $fechaPedido,
        ]);
    }

    if ($request->filled('fecha_entrega')) {
        $fechaEntrega = \Carbon\Carbon::createFromFormat(
            'd/m/Y',
            $request->input('fecha_entrega')
        )->format('Y-m-d');

        $request->merge([
            'fecha_entrega' => $fechaEntrega,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN
    |--------------------------------------------------------------------------
    */

    $request->validate([
        'client_id' => 'required|exists:clients,id',

        'tipo_orden' => 'required|string',

        'fecha_pedido' => 'required|date',

        'fecha_entrega' => 'nullable|date',

        'order_interna' => 'nullable|string|max:255',

        'productos' => 'required|array|min:1',

        'productos.*.product_id' => [
            'required',
            'exists:products,id',
        ],

        'productos.*.cantidad' => [
            'required',
            'numeric',
            'gt:0',
        ],

        'productos.*.precio_unitario' => [
            'required',
            'numeric',
            'gte:0',
        ],
    ]);


    try {

        $order = \DB::transaction(function () use ($request) {

            /*
            |--------------------------------------------------------------------------
            | NUMERO DE ORDEN
            |--------------------------------------------------------------------------
            */

            $lastOrder = Order::max('id') + 1;

            $numeroOrden = 'ORD-' . str_pad(
                $lastOrder,
                6,
                '0',
                STR_PAD_LEFT
            );


            /*
            |--------------------------------------------------------------------------
            | CREAR ORDEN
            |--------------------------------------------------------------------------
            */

            $order = Order::create([
                'numero_orden' => $numeroOrden,

                'created_by' => Auth::id(),

                'client_id' => $request->client_id,

                'tipo_orden' => $request->tipo_orden,

                'fecha_pedido' => $request->fecha_pedido,

                'fecha_entrega' => $request->fecha_entrega,

                'order_interna' => $request->order_interna,

                'estado' => 'INCOMPLETO',

                'observaciones' => null,

                /*
                | No importamos total ni IGV del PDF.
                */
                'subtotal' => 0,

                'igv' => 0,

                'total' => 0,
            ]);


            /*
            |--------------------------------------------------------------------------
            | CREAR DETALLES
            |--------------------------------------------------------------------------
            */

            foreach ($request->productos as $item) {

                $producto = Product::findOrFail(
                    $item['product_id']
                );

                $cantidad = (float) $item['cantidad'];

                $precio = (float) $item['precio_unitario'];


                OrderDetail::create([
                    'order_id' => $order->id,

                    'product_id' => $producto->id,

                    'cantidad_solicitada' => $cantidad,

                    'cantidad_despachada' => 0,

                    /*
                    | Precio unitario tomado del PDF.
                    */
                    'precio_unitario' => $precio,

                    /*
                    | Se calculará posteriormente.
                    */
                    'subtotal' => 0,

                    'estado_item' => 'INCOMPLETO',

                    'lote' => $producto->lote,
                    'fecha_produccion' => $producto->fecha_produccion,
                    'fecha_vencimiento' => $producto->fecha_vencimiento,
                ]);
            }


            return $order;
        });


        /*
        |--------------------------------------------------------------------------
        | LIMPIAR PREVIEW
        |--------------------------------------------------------------------------
        */

        session()->forget('import_pdf_preview');


        /*
        |--------------------------------------------------------------------------
        | REDIRECCIONAR
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('orders.edit', $order)
            ->with(
                'success',
                'Orden PDF importada correctamente como '
                . $order->numero_orden
            );


    } catch (\Throwable $e) {

        return back()
            ->withInput()
            ->with(
                'error',
                'No se pudo crear la orden: '
                . $e->getMessage()
            );
    }
}
        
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
        'fecha_produccion' => 'nullable|date',
        'fecha_vencimiento' => 'nullable|date',
    ]);

    // Guardar únicamente en el detalle de esta orden.
    // No se modifica la ficha maestra de products.
    $changed = false;
    foreach (['lote', 'fecha_produccion', 'fecha_vencimiento'] as $field) {
        if (array_key_exists($field, $validated) && (string) ($validated[$field] ?? '') !== (string) ($item->{$field} ?? '')) {
            $changed = true;
            break;
        }
    }
    if ($changed) {
        $validated += [
            'informacion_confirmada_at' => null,
            'informacion_confirmada_por' => null,
            'informacion_confirmada_lote' => null,
            'informacion_confirmada_produccion' => null,
            'informacion_confirmada_vencimiento' => null,
            'informacion_confirmada_preparado_por' => null,
            'informacion_migrada_at' => null,
            'informacion_migrada_por' => null,
        ];
    }
    $item->update($validated);

    return back()->with(
        'success',
        'Lote, fecha de producción y fecha de vencimiento actualizados correctamente.'
    );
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
    $order->estado = 'COMPLETO';

    // Registrar fecha de cierre solo la primera vez
    if ($order->fecha_cierre === null) {
        $order->fecha_cierre = now();
    }

    $order->save();

    return redirect('/pedidos')->with('success', 'Orden cerrada correctamente');
}

    public function destroy(Order $order)
{
    // eliminar detalles primero (si no tienes cascade)
    $order->details()->delete();

    $order->delete();

    return redirect()->route('orders.index')
        ->with('success', 'Orden eliminada correctamente');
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
    $order->load([
        'client',
        'details.product'
    ]);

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
        'creator',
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

    public function addProduct(
    Request $request,
    Order $order,
    
)
{
    $product = Product::findOrFail(
        $request->product_id
    );
    OrderDetail::create([

        'order_id' => $order->id,

        'product_id' => $product->id,

        'cantidad_solicitada' =>
            $request->cantidad_solicitada,

        'cantidad_despachada' => 0,

        'precio_unitario' =>
            $request->precio_unitario,

        'subtotal' => 0,

        'estado_item' =>
            'INCOMPLETO',

        // Snapshot de trazabilidad del producto al momento de agregarlo.
        // Las modificaciones posteriores se guardan solo en este detalle.
        'lote' => $product->lote,
        'fecha_produccion' => $product->fecha_produccion,
        'fecha_vencimiento' => $product->fecha_vencimiento,
    ]);

    return back()->with(
        'success',
        'Producto agregado'
    );
}
public function stockPedidos()
{
    $detalles = OrderDetail::with('product')
        ->whereHas('order', function ($query) {
            $query->where('estado', '!=', 'COMPLETO')
                ->whereIn('tipo_orden', [
                    'LOCAL',
                    'SUPERMERCADO',
                    'SUPERMERCADOS',
                    'ENCOMIENDA',
                    'ENCOMIENDAS',
                ]);
        })
        ->whereHas('product', function ($query) {
            $query->where('activo', true);
        })
        ->get();

    $productos = $detalles
        ->groupBy('product_id')
        ->map(function ($items) {

            $producto = $items->first()->product;

            if (!$producto) {
                return null;
            }

            // Calcular las cantidades pendientes de despacho.
            $solicitado = $items->sum(function ($item) {
                return (float) $item->cantidad_solicitada;
            });

            $despachado = $items->sum(function ($item) {
                return (float) $item->cantidad_despachada;
            });

            $pendiente = max(
                0,
                $solicitado - $despachado
            );

            // Stock actual del producto.
            $stock = (float) ($producto->stock ?? 0);

            // Unidades que contiene cada caja.
            $cantidadPorCaja = (float) (
                $producto->unidadesxcaja
                ?? $producto->cantidad_por_caja
                ?? 0
            );

            // Unidades que faltan para atender los pedidos.
            $faltante = max(
                0,
                $pendiente - $stock
            );

            // Determinar el estado del producto.
            if ($pendiente <= 0) {

                $estado = 'SIN PENDIENTE';

            } elseif ($stock >= $pendiente) {

                $estado = 'STOCK SUFICIENTE';

            } elseif ($stock > 0) {

                $estado = 'STOCK PARCIAL';

            } else {

                $estado = 'SOLICITAR PRODUCCIÓN';
            }

            return [
                'id' => $producto->id,

                'codigo' => $producto->sku
                    ?? $producto->barcode
                    ?? '—',

                'nombre' => $producto->nombre,

                'solicitado' => $solicitado,

                'despachado' => $despachado,

                'pendiente' => $pendiente,

                'stock' => $stock,

                'faltante' => $faltante,

                'cantidad_por_caja' => $cantidadPorCaja,

                'estado' => $estado,
            ];
        })
        ->filter(function ($producto) {
            return $producto !== null
                && $producto['pendiente'] > 0;
        })
        ->sortByDesc('faltante')
        ->values();

    return response()->json($productos);
}
    public function index(Request $request)
{
    $query = Order::with('client')
    ->where('estado', '!=', 'COMPLETO');

    if ($request->filled('fecha_inicio')) {

        $query->whereDate(
            'fecha_pedido',
            '>=',
            $request->fecha_inicio
        );
    }

    if ($request->filled('fecha_fin')) {

        $query->whereDate(
            'fecha_pedido',
            '<=',
            $request->fecha_fin
        );
    }

    if ($request->filled('estado')) {

        $query->where(
            'estado',
            $request->estado
        );
    }

    $orders = $query
        ->latest()
        ->paginate(20);

    return view(
        'orders.index',
        compact('orders')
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

    'created_by' => Auth::id(),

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
    $order->load([
        'client',
        'details.product',
        'bultos.detalles.product'
    ]);

    // Recalcular subtotales despachados antes de agregar atributos virtuales
    // al modelo. Así Eloquent no intenta guardar prepared_by_name en PostgreSQL.
    // La pérdida solo aplica cuando el despacho fue confirmado explícitamente
    // (incluido un cero).
    foreach ($order->details as $detail) {
        $cantidad = (float) ($detail->cantidad_despachada ?? 0);
        $precio = (float) ($detail->precio_unitario ?? 0);
        $subtotalDetalle = round($cantidad * $precio, 2);

        if ((float) $detail->subtotal !== $subtotalDetalle) {
            $detail->subtotal = $subtotalDetalle;
            $detail->save();
        }
    }

    // Resolver el usuario que armó cada detalle sin alterar la base de datos.
    // prepared_by_name es un atributo virtual usado únicamente por la vista.
    $preparerIds = $order->details
        ->pluck('preparado_por')
        ->filter()
        ->unique()
        ->values();

    $preparerNames = $preparerIds->isNotEmpty()
        ? \Illuminate\Support\Facades\DB::table('users')
            ->whereIn('id', $preparerIds)
            ->pluck('name', 'id')
        : collect();

    foreach ($order->details as $detail) {
        $detail->setAttribute(
            'prepared_by_name',
            $preparerNames->get($detail->preparado_por)
        );
    }

    // Recalcular el resumen de la orden desde los detalles.
    $order->subtotal = round(
        (float) $order->details()->sum('subtotal'),
        2
    );

    $order->igv = round($order->subtotal * 0.18, 2);

    $order->total = round(
        $order->subtotal + $order->igv,
        2
    );

    $order->save();

    $products = \App\Models\Product::where('activo', true)
        ->orderBy('nombre')
        ->get();

    $tipo = strtoupper(trim($order->tipo_orden));

    if ($tipo == 'SUPERMERCADO') {
        return view('orders.edit', compact('order', 'products'));
    }

    if ($tipo == 'LOCAL') {
        return view('orders.edit_local', compact('order', 'products'));
    }

    if ($tipo == 'ENCOMIENDA') {
        return view('orders.edit_encomienda', compact('order', 'products'));
    }

    if ($tipo == 'EXPORTACION') {
        $order->load([
            'client',
            'details.product',
            'pallets.detalles.product',
            'pallets.detalles.orderDetail',
        ]);

        return view(
            'orders.edit_exportacion',
            compact('order', 'products')
        );
    }

    abort(404, 'Tipo de orden no reconocido.');
}  

public function updateDetail(Request $request, OrderDetail $detail)
{
    $validated = $request->validate([
        'cantidad_solicitada' => ['required', 'numeric', 'gte:0'],
        'cantidad_despachada' => ['required', 'numeric', 'gte:0'],
        'precio_unitario' => ['required', 'numeric', 'gte:0'],
        'personal_despacho' => ['nullable', 'string', 'max:255'],
        'paleta' => ['nullable', 'string', 'max:100'],
        'lote' => ['sometimes', 'nullable', 'string', 'max:100'],
        'fecha_vencimiento' => ['sometimes', 'nullable', 'date'],
        'fecha_produccion' => ['sometimes', 'nullable', 'date'],
        'nivel' => ['sometimes', 'nullable', 'string', 'max:100'],
        'ubicacion' => ['sometimes', 'nullable', 'string', 'max:255'],
    ]);

    try {
        $resultado = \DB::transaction(function () use ($request, $detail, $validated) {
            // Bloquear detalle y producto durante la operación para evitar
            // que dos operarios consuman simultáneamente el mismo stock.
            $detalle = OrderDetail::whereKey($detail->id)
                ->lockForUpdate()
                ->firstOrFail();

            $producto = Product::whereKey($detalle->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            $cantidadSolicitada = (float) $validated['cantidad_solicitada'];
            $cantidadDespachada = (float) $validated['cantidad_despachada'];
            $precio = (float) $validated['precio_unitario'];
            $cantidadAntes = (float) ($detalle->cantidad_despachada ?? 0);
            $diferencia = $cantidadDespachada - $cantidadAntes;

            if ($cantidadDespachada > $cantidadSolicitada) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cantidad_despachada' => 'La cantidad despachada no puede superar la cantidad solicitada.',
                ]);
            }

            $stockDisponible = (float) ($producto->stock ?? 0);

            if ($diferencia > 0 && $stockDisponible < $diferencia) {
                $mensaje = $stockDisponible <= 0
                    ? 'Producto SIN STOCK. No se puede registrar un despacho adicional.'
                    : 'Stock insuficiente. Disponible: ' . $stockDisponible . ' | Adicional solicitado: ' . $diferencia;

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cantidad_despachada' => $mensaje,
                ]);
            }

            // Si se reduce un despacho previamente registrado, se devuelve stock.
            if ($diferencia > 0) {
                $producto->stock = $stockDisponible - $diferencia;
                $producto->save();
            } elseif ($diferencia < 0) {
                $producto->stock = $stockDisponible + abs($diferencia);
                $producto->save();
            }

            if ($cantidadDespachada <= 0) {
                $estado = 'INCOMPLETO';
            } elseif ($cantidadDespachada < $cantidadSolicitada) {
                $estado = 'PARCIAL';
            } else {
                $estado = 'COMPLETO';
            }

            $updateData = [
                'cantidad_solicitada' => $cantidadSolicitada,
                'cantidad_despachada' => $cantidadDespachada,
                'despacho_confirmado' => $request->exists('cantidad_despachada'),
                'precio_unitario' => $precio,
                'estado_item' => $estado,
                'subtotal' => round($cantidadDespachada * $precio, 2),
            ];

            foreach (['paleta', 'lote', 'fecha_produccion', 'fecha_vencimiento', 'nivel', 'ubicacion'] as $campo) {
                if ($request->has($campo)) {
                    $updateData[$campo] = $request->input($campo);
                }
            }

            if (array_key_exists('paleta', $updateData)) {
                $nuevaPaleta = strtoupper(trim((string) $updateData['paleta']));
                $paletaActual = strtoupper(trim((string) $detalle->paleta));

                if ($nuevaPaleta !== '' && $nuevaPaleta !== $paletaActual) {
                    $countActual = $detalle->order->details()
                        ->where('id', '!=', $detalle->id)
                        ->whereRaw('UPPER(paleta) = ?', [$nuevaPaleta])
                        ->count();

                    if ($countActual >= 10) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'paleta' => "La paleta {$nuevaPaleta} ya tiene {$countActual} ítems (máximo 10).",
                        ]);
                    }
                }

                $updateData['paleta'] = $nuevaPaleta;
            }

            $metadataChanged = false;
            foreach (['lote', 'fecha_produccion', 'fecha_vencimiento', 'cantidad_solicitada'] as $campo) {
                if (array_key_exists($campo, $updateData) && (string) ($updateData[$campo] ?? '') !== (string) ($detalle->{$campo} ?? '')) {
                    $metadataChanged = true;
                    break;
                }
            }
            if ($metadataChanged) {
                $updateData += [
                    'informacion_confirmada_at' => null,
                    'informacion_confirmada_por' => null,
                    'informacion_confirmada_lote' => null,
                    'informacion_confirmada_produccion' => null,
                    'informacion_confirmada_vencimiento' => null,
            'informacion_confirmada_preparado_por' => null,
            'informacion_migrada_at' => null,
            'informacion_migrada_por' => null,
                ];
            }

            $detalle->update($updateData);

            if ($request->filled('personal_despacho')) {
                $detalle->personal_despacho = trim((string) $request->input('personal_despacho'));
                $detalle->save();
            }

            $order = Order::whereKey($detalle->order_id)->lockForUpdate()->firstOrFail();
            $estadoAnterior = $order->estado;
            $order->subtotal = (float) $order->details()->sum('subtotal');
            $order->igv = round($order->subtotal * 0.18, 2);
            $order->total = $order->subtotal + $order->igv;

            if ($order->tipo_orden != 'ENCOMIENDA') {
                $items = $order->details()->get();
                $totalSolicitado = (float) $items->sum('cantidad_solicitada');
                $totalDespachado = (float) $items->sum('cantidad_despachada');

                if ($totalDespachado <= 0) {
                    $order->estado = 'INCOMPLETO';
                } elseif ($totalDespachado >= $totalSolicitado) {
                    $order->estado = 'COMPLETO';
                } else {
                    $order->estado = 'PARCIAL';
                }

                if ($order->estado === 'COMPLETO' && $estadoAnterior !== 'COMPLETO') {
                    $order->fecha_cierre = now();
                } elseif ($order->estado !== 'COMPLETO' && $estadoAnterior === 'COMPLETO') {
                    $order->fecha_cierre = null;
                }
            }

            $order->save();

            return [
                'success' => true,
                'estado' => $estado,
                'stock' => (float) ($producto->fresh()->stock ?? 0),
                'cantidad_despachada' => $cantidadDespachada,
                'personal_despacho' => $detalle->personal_despacho,
                'paleta' => $detalle->paleta,
            ];
        }, 3);

        if ($request->expectsJson()) {
            return response()->json($resultado);
        }

        return back()->with('success', 'Detalle actualizado correctamente');

    } catch (\Illuminate\Validation\ValidationException $e) {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        }
        throw $e;
    }
}

    public function destroyDetail(OrderDetail $detail)
{
    $order = $detail->order;
    $estadoAnteriorDestroy = $order->estado;

    // eliminar item
    $detail->delete();

    // recalcular totales
    $order->subtotal = $order->details()->sum('subtotal');
    $order->igv = round($order->subtotal * 0.18, 2);
    $order->total = $order->subtotal + $order->igv;

    // recalcular estado de la orden
    $items = $order->details;

    if ($items->isEmpty()) {
        $order->estado = 'INCOMPLETO';
    } elseif ($items->every(fn ($i) => $i->estado_item === 'COMPLETO')) {
        $order->estado = 'COMPLETO';
    } elseif ($items->contains(fn ($i) => $i->estado_item === 'PARCIAL')) {
        $order->estado = 'PARCIAL';
    } else {
        $order->estado = 'INCOMPLETO';
    }
    if ($order->estado === 'COMPLETO' && $estadoAnteriorDestroy !== 'COMPLETO') {
        $order->fecha_cierre = now();
    } elseif ($order->estado !== 'COMPLETO' && $estadoAnteriorDestroy === 'COMPLETO') {
        $order->fecha_cierre = null;
    }
        $order->save();

    return back()->with('success', 'Producto eliminado de la orden');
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