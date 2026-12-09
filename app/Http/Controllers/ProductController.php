<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductSupplyConfiguration;
use App\Services\SupplyMaterialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
   public function index(Request $request)
{
    $query = Product::query();

    if ($request->filled('search')) {

        $query->where(function($q) use ($request){

            $q->where('nombre', 'like', '%'.$request->search.'%')
                ->orWhere('sku', 'like', '%'.$request->search.'%')
                ->orWhere('barcode', 'like', '%'.$request->search.'%')
                ->orWhere('box_barcode', 'like', '%'.$request->search.'%')
                ->orWhere('lote', 'like', '%'.$request->search.'%');
        });
    }

    if ($request->filled('category_id')) {

    $query->where(
        'category_id',
        $request->category_id
    );
}

    $products = $query
        ->latest()
        ->get();

$categories = Category::where('activo', true)
    ->orderBy('nombre')
    ->get();

    // Análisis de rotación por frecuencia de pedidos con despacho real.
    // Se cuentan pedidos distintos por producto, no unidades despachadas.
    $rotacionAnalisis = [];
    $fechaAnalisis = now();
    $periodosRotacion = [30, 60, 90, 180];

    foreach ($periodosRotacion as $dias) {
        $desde = $fechaAnalisis->copy()->subDays($dias)->startOfDay();

        $salidas = DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->select('order_details.product_id')
            ->selectRaw('COUNT(DISTINCT order_details.order_id) AS salidas')
            ->selectRaw('COALESCE(SUM(order_details.cantidad_despachada), 0) AS unidades')
            ->whereNotNull('order_details.product_id')
            ->where('order_details.cantidad_despachada', '>', 0)
            ->whereRaw('COALESCE(order_details.fecha_preparacion, orders.fecha_entrega, orders.fecha_pedido) >= ?', [$desde])
            ->whereRaw('COALESCE(order_details.fecha_preparacion, orders.fecha_entrega, orders.fecha_pedido) <= ?', [$fechaAnalisis])
            ->groupBy('order_details.product_id')
            ->get();

        foreach ($salidas as $fila) {
            $id = (string) $fila->product_id;
            $rotacionAnalisis[$id][$dias] = [
                'salidas' => (int) $fila->salidas,
                'unidades' => (float) $fila->unidades,
            ];
        }
    }


    return view(
    'products.index',
    compact(
        'products',
        'categories',
        'rotacionAnalisis'
    ));
}

    public function create()
{
    $categories = Category::where('activo', true)
        ->orderBy('nombre')
        ->get();

    return view(
        'products.create',
        compact('categories')
    );
}

    public function store(Request $request)
    {
        $request->validate([
            'sku' => 'required|unique:products',
            'nombre' => 'required',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'precio_mayorista' => 'nullable|numeric|min:0',
            'precio_minorista' => 'nullable|numeric|min:0',
            'precio_supermercado' => 'nullable|numeric|min:0',
            'tiempo_armado_caja_local' => 'nullable|integer|min:1',
            'tiempo_armado_caja_supermercado' => 'nullable|integer|min:1',
        ]);

        $imagePath = null;

        if ($request->hasFile('imagen')) {
            $imagePath = $request->file('imagen')
                ->store('products', 'public');
        }

        Product::create([
            'sku' => $request->sku,
            'barcode' => $request->barcode,
            'box_barcode' => $request->box_barcode,
            'category_id' => $request->category_id,
            'nombre' => $request->nombre,
            'marca' => $request->marca,
            'categoria' => $request->categoria,
            'descripcion' => $request->descripcion,
            'advertencias' => $request->advertencias
            ? implode(',', $request->advertencias)
            : null,
            'peso' => $request->peso ?? 0,
            'precio_mayorista' => $request->input('precio_mayorista') !== null && $request->input('precio_mayorista') !== '' ? $request->input('precio_mayorista') : null,
            'precio_minorista' => $request->input('precio_minorista') !== null && $request->input('precio_minorista') !== '' ? $request->input('precio_minorista') : null,
            'precio_supermercado' => $request->input('precio_supermercado') !== null && $request->input('precio_supermercado') !== '' ? $request->input('precio_supermercado') : null,
            'imagen' => $imagePath,

            'lote' => $request->lote,
            'fecha_produccion' => $request->fecha_produccion,
            'fecha_vencimiento' => $request->fecha_vencimiento,

            'cantidad_por_caja' => $request->cantidad_por_caja,

            'tiempo_armado_caja_local' => $request->filled('tiempo_armado_caja_local') ? $request->input('tiempo_armado_caja_local') : null,
            'tiempo_armado_caja_supermercado' => $request->filled('tiempo_armado_caja_supermercado') ? $request->input('tiempo_armado_caja_supermercado') : null,

            'rotacion' => $request->rotacion,

            'stock' => $request->stock ?? 0,
            'stock_minimo' => $request->stock_minimo ?? 0,

            'activo' => true
        ]);

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto registrado correctamente');
    }

    public function edit(Product $product, SupplyMaterialService $materialService)
{
    $categories = Category::where('activo', true)
        ->orderBy('nombre')
        ->get();

    // LABEL es una colección: un producto puede utilizar varias etiquetas.
    // Los demás tipos continúan siendo una configuración individual.
    $supplyConfigurations = ProductSupplyConfiguration::where('product_id', $product->id)
        ->orderBy('id')
        ->get();

    $labelConfigurations = $supplyConfigurations->where('tipo', 'LABEL')->values();
    $singleSupplyConfigurations = $supplyConfigurations
        ->whereIn('tipo', ['STICKER', 'PRECINTO', 'CAJA'])
        ->keyBy('tipo');

    $selectedSupplyMaterials = ['LABEL' => []];
    foreach ($labelConfigurations as $configuration) {
        try {
            $selectedSupplyMaterials['LABEL'][$configuration->id] = $materialService->find('LABEL', (int) $configuration->material_id);
        } catch (\Throwable $e) {
            $selectedSupplyMaterials['LABEL'][$configuration->id] = null;
        }
    }
    foreach ($singleSupplyConfigurations as $tipo => $configuration) {
        try {
            $selectedSupplyMaterials[$tipo] = $materialService->find($tipo, (int) $configuration->material_id);
        } catch (\Throwable $e) {
            $selectedSupplyMaterials[$tipo] = null;
        }
    }

    return view(
        'products.edit',
        compact('product', 'categories', 'supplyConfigurations', 'selectedSupplyMaterials', 'labelConfigurations', 'singleSupplyConfigurations')
    );
}

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'sku' => 'required',
            'nombre' => 'required',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'imagen_url' => 'nullable|url|max:2048',
            'precio_mayorista' => 'nullable|numeric|min:0',
            'precio_minorista' => 'nullable|numeric|min:0',
            'precio_supermercado' => 'nullable|numeric|min:0',
            'tiempo_armado_caja_local' => 'nullable|integer|min:1',
            'tiempo_armado_caja_supermercado' => 'nullable|integer|min:1',
            'eliminar_imagen' => 'nullable|boolean',
        ]);

        $supplyRules = [
            'usar_cajas' => 'nullable|boolean',
            'suministros' => 'nullable|array',
            'suministros.LABEL' => 'nullable|array',
            'suministros.LABEL.*.material_id' => [
                'nullable', 'integer',
                Rule::exists('labels', 'id')->where(fn ($query) => $query->where('activo', true)),
            ],
            'suministros.LABEL.*.consumo_por_unidad' => ['nullable', 'numeric', 'min:0.0001', 'required_with:suministros.LABEL.*.material_id'],
        ];

        $materialTables = [
            'STICKER' => 'stickers',
            'PRECINTO' => 'precintos',
            'CAJA' => 'cajas',
        ];

        foreach ($materialTables as $tipo => $table) {
            $supplyRules["suministros.{$tipo}.material_id"] = [
                'nullable', 'integer',
                Rule::exists($table, 'id')->where(fn ($query) => $query->where('activo', true)),
            ];
            $supplyRules["suministros.{$tipo}.consumo_por_unidad"] = [
                'nullable', 'numeric', 'min:0.0001', "required_with:suministros.{$tipo}.material_id",
            ];
        }


        $request->validate($supplyRules, [
            'suministros.*.material_id.exists' => 'El suministro seleccionado no existe o está inactivo.',
            'suministros.*.consumo_por_unidad.required_with' => 'Indica el consumo por unidad del suministro seleccionado.',
            'suministros.*.consumo_por_unidad.min' => 'El consumo por unidad debe ser mayor que cero.',
        ]);

        // Mantener la imagen actual si no se selecciona archivo, URL ni eliminación.
        $imagePath = $product->imagen;
        $oldImagePath = $product->imagen;

        if ($request->hasFile('imagen')) {
            // El archivo subido tiene prioridad sobre la URL externa.
            $imagePath = $request->file('imagen')->store('products', 'public');
        } elseif ($request->filled('imagen_url')) {
            // Se guarda la URL directamente en el campo imagen.
            $imagePath = trim($request->input('imagen_url'));
        } elseif ($request->boolean('eliminar_imagen')) {
            $imagePath = null;
        }

        DB::transaction(function () use ($product, $request, $imagePath) {
            $product->update([
                'sku' => $request->sku,
                'barcode' => $request->barcode,
                'box_barcode' => $request->box_barcode,
                'category_id' => $request->category_id,
                'nombre' => $request->nombre,
                'marca' => $request->marca,
                'categoria' => $request->categoria,
                'descripcion' => $request->descripcion,
                'advertencias' => $request->advertencias
                    ? implode(',', $request->advertencias)
                    : null,
                'peso' => $request->peso ?? 0,
                'precio_mayorista' => $request->input('precio_mayorista') !== null && $request->input('precio_mayorista') !== '' ? $request->input('precio_mayorista') : null,
                'precio_minorista' => $request->input('precio_minorista') !== null && $request->input('precio_minorista') !== '' ? $request->input('precio_minorista') : null,
                'precio_supermercado' => $request->input('precio_supermercado') !== null && $request->input('precio_supermercado') !== '' ? $request->input('precio_supermercado') : null,
                'imagen' => $imagePath,
                'lote' => $request->lote,
                'fecha_produccion' => $request->fecha_produccion,
                'fecha_vencimiento' => $request->fecha_vencimiento,
                'cantidad_por_caja' => $request->cantidad_por_caja,
                'tiempo_armado_caja_local' => $request->filled('tiempo_armado_caja_local') ? $request->input('tiempo_armado_caja_local') : null,
                'tiempo_armado_caja_supermercado' => $request->filled('tiempo_armado_caja_supermercado') ? $request->input('tiempo_armado_caja_supermercado') : null,
                'rotacion' => $request->rotacion,
                'stock' => $request->stock,
                'stock_minimo' => $request->stock_minimo,
            ]);

            $this->syncProductSupplies($product, $request);
        });

        // Eliminar el archivo anterior solo después de guardar correctamente el producto.
        if (
            $oldImagePath &&
            $oldImagePath !== $imagePath &&
            !\Illuminate\Support\Str::startsWith($oldImagePath, ['http://', 'https://'])
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto actualizado correctamente');
    }

    /**
     * Sincroniza la configuración de suministros del producto.
     * Solo guarda equivalencias; nunca modifica existencias ni movimientos.
     */
    private function syncProductSupplies(Product $product, Request $request): void
    {
        // Etiquetas: sincronización múltiple. Se conservan solo las filas enviadas.
        $labels = collect($request->input('suministros.LABEL', []))
            ->filter(fn ($row) => !empty($row['material_id']))
            ->values();

        $labelIds = [];
        foreach ($labels as $row) {
            $configuration = ProductSupplyConfiguration::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'tipo' => 'LABEL',
                    'material_id' => (int) $row['material_id'],
                ],
                [
                    'consumo_por_unidad' => $row['consumo_por_unidad'],
                    'activo' => true,
                ]
            );
            $labelIds[] = $configuration->id;
        }

        $deleteLabels = ProductSupplyConfiguration::where('product_id', $product->id)
            ->where('tipo', 'LABEL');
        if ($labelIds) {
            $deleteLabels->whereNotIn('id', $labelIds)->delete();
        } else {
            $deleteLabels->delete();
        }

        // Sticker, precinto y caja mantienen una sola configuración por tipo.
        foreach (['STICKER', 'PRECINTO', 'CAJA'] as $tipo) {
            if ($tipo === 'CAJA' && !$request->boolean('usar_cajas')) {
                ProductSupplyConfiguration::where('product_id', $product->id)->where('tipo', 'CAJA')->delete();
                continue;
            }

            $materialId = $request->input("suministros.{$tipo}.material_id");
            $consumo = $request->input("suministros.{$tipo}.consumo_por_unidad");
            if (!$materialId) {
                ProductSupplyConfiguration::where('product_id', $product->id)->where('tipo', $tipo)->delete();
                continue;
            }

            ProductSupplyConfiguration::updateOrCreate(
                ['product_id' => $product->id, 'tipo' => $tipo],
                ['material_id' => (int) $materialId, 'consumo_por_unidad' => $consumo, 'activo' => true]
            );
        }
    }

    public function destroy(Product $product)
    {
        if (
            $product->imagen &&
            !\Illuminate\Support\Str::startsWith($product->imagen, ['http://', 'https://'])
        ) {
            Storage::disk('public')->delete($product->imagen);
        }

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto eliminado correctamente');
    }
    public function proyectado()
{
    $products = Product::with(['orderDetails' => function($q){
        $q->where('created_at', '>=', now()->subDays(60))
          ->whereHas('order', fn($o) => $o->where('estado','COMPLETO'));
    }])->orderBy('nombre')->get();

    $products = $products->map(function($p){
        $totalDespachado = $p->orderDetails->sum('cantidad_despachada');
        $ventasDiarias   = $totalDespachado / 60;

        $p->ventas_diarias   = round($ventasDiarias, 2);
        $p->proyectado_7d    = round($ventasDiarias * 7);
        $p->proyectado_30d   = round($ventasDiarias * 30);
        $p->cobertura_dias   = $ventasDiarias > 0
                                ? round($p->stock / $ventasDiarias)
                                : null;
        return $p;
    });

    $categories = \App\Models\Category::orderBy('nombre')->get();

    return view('products.proyectado', compact('products','categories'));
}
}
