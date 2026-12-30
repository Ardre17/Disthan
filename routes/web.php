<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseMapController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ProductionOrderController;
use App\Http\Controllers\KardexController;
use App\Http\Controllers\ReconciliacionController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\RawMaterialEntryController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\StickerController;
use App\Http\Controllers\PrecintoController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\OrderPreparationController;
use App\Http\Controllers\ProductEntryController;
use App\Http\Controllers\ProductLogisticController;
use App\Http\Controllers\JoselitoController;
use App\Http\Controllers\DalsaController;
use App\Http\Controllers\PalletController;
use App\Http\Controllers\StockCountController;
use App\Http\Controllers\DesmedroController;
use App\Http\Controllers\RechazoController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\OrderValidationController;
use App\Http\Controllers\ProductionOutputController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupplyOrderController;
use App\Http\Controllers\MobileProductController;
use App\Http\Controllers\MobileOrderController;
use App\Http\Controllers\CatalogoComercialController;
use App\Http\Controllers\ProductionCenterController;
use App\Http\Controllers\CommercialIntelligenceController;
use App\Http\Controllers\AICommercialAnalysisController;
use App\Http\Controllers\SupplyReceiptController;
use App\Http\Controllers\SupplySupplierController;
use App\Http\Controllers\ProductionOrderSupplyGuideController;
use App\Http\Controllers\PreparationMonitorController;
use App\Http\Controllers\ProductPreparationTimesController;
use App\Http\Controllers\MuestraController;
// Agregar dentro del grupo middleware('auth') existente, sin duplicar el grupo.
use App\Http\Controllers\DalsaWarehouseMapController;
use App\Http\Controllers\AlmacenExteriorController;

Route::prefix('warehouse/exterior')
    ->name('warehouse.exterior.')
    ->middleware('auth')
    ->controller(AlmacenExteriorController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/ubicaciones', 'store')->name('ubicaciones.store');
        Route::post('/{ubicacion}/assign', 'assign')->name('assign');
        Route::post('/{ubicacion}/retirar', 'retirar')->name('retirar');
        Route::delete('/{ubicacion}/clear', 'clear')->name('clear');
    });

// Dentro del grupo middleware('auth'):
Route::get('/muestras/crear', [MuestraController::class, 'create'])->name('muestras.create');
Route::post('/muestras', [MuestraController::class, 'store'])->name('muestras.store');
Route::get('/muestras/{order}/control', [MuestraController::class, 'control'])->name('muestras.control');
Route::put('/muestras/{order}/datos', [MuestraController::class, 'actualizarDatos'])->name('muestras.datos');
Route::post('/muestras/{order}/productos', [MuestraController::class, 'agregarProducto'])->name('muestras.producto');
Route::put('/muestras/detalle/{detail}/salida', [MuestraController::class, 'actualizarSalida'])->name('muestras.salida');

Route::get('/muestras', [MuestraController::class, 'index'])->name('muestras.index');
Route::post('/muestras', [MuestraController::class, 'store'])->name('muestras.store');

 Route::post('/inteligencia-comercial/analisis-ia', [AICommercialAnalysisController::class, 'analyze'])
        ->name('commercial-intelligence.ai');
    Route::post('/inteligencia-comercial/analisis-ia/pdf', [AICommercialAnalysisController::class, 'downloadPdf'])
        ->name('commercial-intelligence.ai.pdf');
        
Route::get('production-supply-guides/{guide}/pdf', [ProductionOrderSupplyGuideController::class, 'pdf'])
    ->middleware('auth')->whereNumber('guide')->name('production-supply-guides.pdf');
// Agregar dentro del grupo autenticado (auth), sin quitar las rutas existentes:
Route::prefix('guias-suministros-op')->name('production-supply-guides.')->controller(ProductionOrderSupplyGuideController::class)->middleware('auth')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/op/{production_order}', 'createDraft')->name('create');
    Route::get('/{guide}', 'show')->name('show');
    Route::put('/{guide}', 'updateDraft')->name('update');
    Route::delete('/{guide}', 'destroyDraft')->name('destroy');
    Route::post('/{guide}/confirmar', 'confirm')->name('confirm');
});


Route::get(
    '/supply-orders/{supplyOrder}/edit',
    [SupplyOrderController::class, 'edit']
)->whereNumber('supplyOrder')
  ->name('supply-orders.edit');

Route::put(
    '/supply-orders/{supplyOrder}',
    [SupplyOrderController::class, 'update']
)->whereNumber('supplyOrder')
  ->name('supply-orders.update');

Route::middleware(['auth'])->group(function () {
    Route::prefix('centro-suministros')->name('supply-receipts.')->group(function () {
        Route::get('/', [LabelController::class, 'index'])->name('index');
        Route::get('/crear', [SupplyReceiptController::class, 'create'])->name('create');
        Route::post('/', [SupplyReceiptController::class, 'store'])->name('store');
        Route::get('/{supplyReceipt}', [SupplyReceiptController::class, 'show'])->name('show');
        Route::post('/{supplyReceipt}/confirmar', [SupplyReceiptController::class, 'confirm'])->name('confirm');
        Route::post('/{supplyReceipt}/anular', [SupplyReceiptController::class, 'cancel'])->name('cancel');
    });
    Route::resource('proveedores-suministros', SupplySupplierController::class)
        ->only(['index','store','update'])
        ->parameters(['proveedores-suministros' => 'supplySupplier'])
        ->names('supply-suppliers');
});


Route::prefix('centro-produccion')->name('production-center.')->controller(ProductionCenterController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/crear', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{production_order}/imprimir', 'printOrder')->name('print');
    Route::get('/{production_order}/metricas', 'liveMetrics')->name('metrics');
    Route::get('/{production_order}', 'show')->name('show');

    Route::post('/{production_order}/jornadas', 'startShift')->name('shifts.start');
    Route::post('/jornadas/{shift}/pausar', 'pauseShift')->name('shifts.pause');
    Route::post('/jornadas/{shift}/reanudar', 'resumeShift')->name('shifts.resume');
    Route::post('/jornadas/{shift}/cerrar', 'closeShift')->name('shifts.close');
    Route::post('/jornadas/{shift}/avance', 'updateShiftProgress')->name('shifts.progress');

    Route::post('/{production_order}/finalizar', 'finishOrder')->name('finish');

    Route::get('/configuracion/tiempos', 'standards')->name('standards');
    Route::post('/configuracion/tiempos', 'saveStandard')->name('standards.save');
});

Route::prefix('catalogo-comercial')
    ->name('catalogo.publico.')
    ->controller(CatalogoComercialController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/productos/{product}', 'show')
            ->whereNumber('product')
            ->name('show');
    });

// Añadir DENTRO del grupo existente protegido por auth. Si ya hay rutas mobile.products, conservar solo una copia.
Route::prefix('mobile')->name('mobile.')->middleware('auth')->group(function () {
    Route::post('/orders/{order}/prepare/{detail}/timer/start', [MobileOrderController::class, 'startTimer'])
    ->whereNumber('order')->whereNumber('detail')->name('orders.timer.start');
Route::post('/orders/{order}/prepare/{detail}/timer/pause', [MobileOrderController::class, 'pauseTimer'])
    ->whereNumber('order')->whereNumber('detail')->name('orders.timer.pause');
Route::post('/orders/{order}/prepare/{detail}/timer/resume', [MobileOrderController::class, 'resumeTimer'])
    ->whereNumber('order')->whereNumber('detail')->name('orders.timer.resume');
Route::post('/orders/{order}/prepare/{detail}/timer/finish', [MobileOrderController::class, 'finishTimer'])
    ->whereNumber('order')->whereNumber('detail')->name('orders.timer.finish');
    Route::get('/', [MobileOrderController::class, 'home'])->name('home');
    Route::get('/products', [MobileProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}/edit', [MobileProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [MobileProductController::class, 'update'])->name('products.update');
    Route::get('/orders', [MobileOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [MobileOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/prepare/{detail}', [MobileOrderController::class, 'savePreparation'])->name('orders.prepare');
});

Route::get(
    '/supply-orders',
    [SupplyOrderController::class, 'index']
)->name('supply-orders.index');

Route::get(
    '/supply-orders/create',
    [SupplyOrderController::class, 'create']
)->name('supply-orders.create');

/*
|--------------------------------------------------------------------------
| ABASTECIMIENTO A PLANTAS
|--------------------------------------------------------------------------
| IMPORTANTE: materials debe ir antes de {supplyOrder}.
| Los parámetros dinámicos se restringen a IDs numéricos.
|--------------------------------------------------------------------------
*/
Route::get(
    '/supply-orders/materials',
    [SupplyOrderController::class, 'materials']
)->name('supply-orders.materials');

Route::post(
    '/supply-orders',
    [SupplyOrderController::class, 'store']
)->name('supply-orders.store');

Route::get(
    '/supply-orders/{supplyOrder}/dispatch',
    [SupplyOrderController::class, 'createDispatch']
)->whereNumber('supplyOrder')
  ->name('supply-orders.dispatch.create');

Route::post(
    '/supply-orders/{supplyOrder}/dispatch',
    [SupplyOrderController::class, 'storeDispatch']
)->whereNumber('supplyOrder')
  ->name('supply-orders.dispatch.store');

Route::get(
    '/supply-orders/{supplyOrder}',
    [SupplyOrderController::class, 'show']
)->whereNumber('supplyOrder')
  ->name('supply-orders.show');

Route::delete(
    '/supply-orders/{supplyOrder}',
    [SupplyOrderController::class, 'destroy']
)->whereNumber('supplyOrder')
  ->name('supply-orders.destroy');

Route::get(
    '/produccion/salidas/productos',
    [ProductionOutputController::class, 'productos']
)->name('production.outputs.productos');

Route::post(
    '/produccion/salidas/productos/{product}',
    [ProductionOutputController::class, 'salidaProducto']
)->name('production.outputs.productos.salida');
Route::get(
    '/produccion/salidas/stickers',
    [ProductionOutputController::class, 'stickers']
)->name('production.outputs.stickers');

Route::post(
    '/produccion/salidas/stickers/{sticker}',
    [ProductionOutputController::class, 'salidaSticker']
)->name('production.outputs.stickers.salida');
Route::get(
    '/produccion/salidas/precintos',
    [ProductionOutputController::class, 'precintos']
)->name('production.outputs.precintos');

Route::post(
    '/produccion/salidas/precintos/{precinto}',
    [ProductionOutputController::class, 'salidaPrecinto']
)->name('production.outputs.precintos.salida');

Route::get(
    '/produccion/salidas/etiquetas',
    [ProductionOutputController::class, 'etiquetas']
)->name('production.outputs.etiquetas');

Route::post(
    '/produccion/salidas/etiquetas/{label}',
    [ProductionOutputController::class, 'salidaEtiqueta']
)->name('production.outputs.etiquetas.salida');

Route::get(
    '/produccion/salidas/cajas',
    [ProductionOutputController::class, 'cajas']
)->name('production.outputs.cajas');

Route::post(
    '/produccion/salidas/cajas/{caja}',
    [ProductionOutputController::class, 'salidaCaja']
)->name('production.outputs.cajas.salida');

Route::get(
    '/produccion/salidas',
    [ProductionOutputController::class, 'index']
)->name('production.outputs');

Route::delete(
    '/exportacion/pallet-detalle/{detalle}',
    [PalletController::class, 'destroyDetalle']
)->name('exportacion.pallet.detalle.destroy');

Route::prefix('validacion-pedidos')
    ->name('orders.validation.')
    ->group(function () {

        Route::get('/', [
            OrderValidationController::class,
            'index'
        ])->name('index');

        Route::post('/buscar', [
            OrderValidationController::class,
            'buscar'
        ])->name('buscar');

        Route::post('/{order}/guardar', [
            OrderValidationController::class,
            'guardar'
        ])->name('guardar');

        Route::post('/producto/buscar', [
            OrderValidationController::class,
            'buscarProducto'
        ])->name('producto.buscar');

        Route::get('/{order}/datos', [
            OrderValidationController::class,
            'datos'
        ])->name('datos');

        Route::get('/{order}/historial', [
            OrderValidationController::class,
            'historial'
        ])->name('historial');
    });

Route::put(
    '/orders/{order}/documentos',
    [OrderController::class, 'actualizarDocumentos']
)->name('orders.documentos.update');

Route::get(
    '/production-orders/{production_order}/ver',
    [ProductionOrderController::class, 'ver']
)->name('production-orders.ver');

Route::get(
    '/production-orders/{production_order}/edit',
    [ProductionOrderController::class, 'edit']
)->name('production-orders.edit');

Route::put(
    '/production-orders/{production_order}',
    [ProductionOrderController::class, 'update']
)->name('production-orders.update');

Route::post(
    '/exportacion/{order}/cajas-objetivo',
    [ExportController::class, 'actualizarCajasObjetivo']
)->name('exportacion.cajasObjetivo');

Route::get('/orders/stock-pedidos', [OrderController::class, 'stockPedidos'])
    ->name('orders.stockPedidos');
    
Route::get(
    '/orders/{order}/bultos/etiquetas',
    [OrderController::class, 'etiquetasBultos']
)->name('orders.bultos.etiquetas');

Route::get('/bultos/{bulto}/etiqueta',[OrderController::class, 'etiquetaBulto'])
    ->name('orders.bulto.etiqueta');

Route::get('/order-details/{item}/etiqueta-local',[OrderController::class, 'etiquetaLocal'])
    ->name('orders.etiqueta.local');

Route::get('/order-details/{item}/etiqueta', [OrderController::class, 'etiqueta'])
    ->name('orders.etiqueta');

Route::get('/orders/{order}/pallet/{paleta}/pdf',[OrderController::class,'palletPdf'])
    ->name('orders.pallet.pdf');

Route::post('/exportacion/pallets/{pallet}/agregar-producto',[ExportController::class, 'agregarProducto'])
    ->name('exportacion.pallet.agregarProducto');

Route::post('/exportacion/{order}/pallet', [ExportController::class, 'storePallet'])
    ->name('exportacion.pallet.store');

Route::put('/exportacion/pallets/{pallet}/capacidad', [ExportController::class, 'actualizarCapacidadPallet'])
    ->name('exportacion.pallet.capacidad');

Route::put('/order-details/{item}/lote', [OrderController::class, 'updateLote'])->middleware('auth')->name('orderDetails.updateLote');

Route::get('orders/{order}/carta-calidad', [OrderController::class, 'cartaCalidad'])
     ->name('orders.cartaCalidad');

Route::middleware(['auth'])->group(function () {

    Route::get('/reportes/movimientos', [ReportController::class, 'movimientos'])
    ->name('reports.movimientos');

    Route::get('/reportes/movimientos/imprimir', [ReportController::class, 'imprimirMovimientos'])
    ->name('reports.movimientos.imprimir');

    Route::get('/rechazos',          [RechazoController::class, 'index'])->name('rechazos.index');
    Route::get('/rechazos/crear',    [RechazoController::class, 'create'])->name('rechazos.create');
    Route::post('/rechazos',         [RechazoController::class, 'store'])->name('rechazos.store');

    // AJAX
    Route::get('/rechazos/buscar-orden',      [RechazoController::class, 'buscarOrden'])->name('rechazos.buscarOrden');
    Route::get('/rechazos/orden/{order}',     [RechazoController::class, 'productosOrden'])->name('rechazos.productosOrden');
});

Route::get(
    '/orders/{order}/pdf-encomienda',
    [OrderController::class,'pdfEncomienda']
)->name('orders.pdfEncomienda');

Route::get('/generar/{order}', [PalletController::class, 'generar'])
    ->name('pallets.generar');

Route::prefix('pallets')->group(function () {

    Route::get('/', [PalletController::class, 'index'])
        ->name('pallets.index');

    Route::get('/configuracion', [PalletController::class, 'configuracion'])
        ->name('pallets.configuracion');

    Route::get('/simulador', [PalletController::class, 'simulador'])
        ->name('pallets.simulador');

    Route::post('/simulador', [PalletController::class, 'simular'])
    ->name('pallets.simulador.calcular');

    // Análisis de distribución logística con Fano (IA).
    Route::post('/simulador/analisis-ia', [PalletController::class, 'analizarConFano'])
        ->middleware('auth')
        ->name('pallets.simulador.ia');

    Route::get('/{order}/simulador/pdf', [PalletController::class, 'pdf'])
    ->name('pallets.simulador.pdf');

});

Route::resource('dalsa', DalsaController::class)
     ->only(['index','create','store','show'])
     ->whereNumber('dalsa'); // Evita que /dalsa/guias se interprete como un ID antiguo.

Route::post('dalsa/{dalsa}/movimiento', [DalsaController::class, 'movimiento'])
     ->name('dalsa.movimiento');

Route::get('/products/{product}/logistic', [ProductLogisticController::class, 'edit'])
    ->name('products.logistic.edit');

Route::post('/products/{product}/logistic', [ProductLogisticController::class, 'update'])
    ->name('products.logistic.update');

Route::resource('joselito', JoselitoController::class)
     ->only(['index','create','store','show']);

Route::post('joselito/{joselito}/movimiento', [JoselitoController::class, 'movimiento'])
     ->name('joselito.movimiento');

Route::middleware(['auth'])->group(function () {
    Route::get('/product-entries',        [ProductEntryController::class, 'index'])->name('product-entries.index');
    Route::get('/product-entries/create', [ProductEntryController::class, 'create'])->name('product-entries.create');
    Route::post('/product-entries',       [ProductEntryController::class, 'store'])->name('product-entries.store');

    Route::prefix('desmedros')->name('desmedros.')->group(function () {     
    Route::get('/', [DesmedroController::class, 'index'])->name('index');
    Route::get('/productos/buscar', [DesmedroController::class, 'buscarProducto'])->name('productos.buscar');
    Route::post('/detalle', [DesmedroController::class, 'agregarDetalle'])->name('detalle.store');
    Route::delete('/detalle/{detalle}', [DesmedroController::class, 'quitarDetalle'])->name('detalle.destroy');
    Route::post('/{desmedro}/registrar', [DesmedroController::class, 'registrar'])->name('registrar');
    Route::delete('/{desmedro}', [DesmedroController::class, 'destroy'])->name('destroy');
    Route::get('/{desmedro}', [DesmedroController::class, 'show'])->name('show');
});
    });


Route::resource('cajas', CajaController::class);
Route::post('cajas/{caja}/movimiento', [CajaController::class, 'movimiento'])
     ->name('cajas.movimiento');


Route::resource('stickers', StickerController::class);
Route::post('stickers/{sticker}/movimiento', [StickerController::class, 'movimiento'])
     ->name('stickers.movimiento');

Route::resource('precintos', PrecintoController::class);
Route::post('precintos/{precinto}/movimiento', [PrecintoController::class, 'movimiento'])
     ->name('precintos.movimiento');

Route::prefix('warehouse')->name('warehouse.')->middleware('auth')->group(function () {

// DISTAN Móvil: catálogo y edición de productos
Route::prefix('mobile')->name('mobile.')->group(function () {
    Route::get('/products', [MobileProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}/edit', [MobileProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [MobileProductController::class, 'update'])->name('products.update');
});

    Route::get('/',                       [WarehouseController::class, 'index'])->name('index');
    Route::post('/{location}/assign',     [WarehouseController::class, 'assign'])->name('assign');
    Route::delete('/{location}/clear',    [WarehouseController::class, 'clear'])->name('clear');
});

Route::get(
    '/raw-material-entries/create',
    [RawMaterialEntryController::class,'create']
)->name('raw-material-entries.create');

Route::post(
    '/raw-material-entries',
    [RawMaterialEntryController::class,'store']
)->name('raw-material-entries.store');

Route::resource('labels', LabelController::class);
Route::post('labels/{label}/movimiento', [LabelController::class, 'movimiento'])
     ->name('labels.movimiento');

// Conciliación de inventario: todas las rutas usan el mismo prefijo y nombres.
// Las rutas estáticas se declaran antes de /{id} para evitar conflictos.
Route::middleware(['auth'])->prefix('conciliacion')->name('reconciliacion.')->group(function () {
    Route::get('/', [ReconciliacionController::class, 'index'])->name('index');
    Route::get('/plantilla-csv', [ReconciliacionController::class, 'downloadTemplate'])->name('template');
    Route::post('/previsualizar', [ReconciliacionController::class, 'preview'])->name('preview');
    Route::post('/guardar', [ReconciliacionController::class, 'save'])->name('save');
    Route::get('/{id}', [ReconciliacionController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/{id}/comparar', [ReconciliacionController::class, 'compare'])->whereNumber('id')->name('compare');
    Route::delete('/{id}', [ReconciliacionController::class, 'destroy'])->whereNumber('id')->name('destroy');
});

Route::get('/kardex', [KardexController::class, 'index'])->name('kardex.index');

/*
|--------------------------------------------------------------------------
| SEGURIDAD
|--------------------------------------------------------------------------
| Se retiró la ruta pública /init-db porque ejecutaba migrate:fresh y podía
| borrar todas las tablas y datos de producción.
|--------------------------------------------------------------------------
*/

Route::resource('raw-materials', RawMaterialController::class);
Route::resource('production-orders', ProductionOrderController::class);

Route::post(
    'production-orders/{production_order}/finish',
    [ProductionOrderController::class,'finish']
)->name('production-orders.finish');
/*
|--------------------------------------------------------------------------
| HOME
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Auth::check() 
        ? redirect('/dashboard') 
        : redirect('/login');
});

/*
|--------------------------------------------------------------------------
| DASHBOARD
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| RUTAS PROTEGIDAS
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    require_once __DIR__.'/dalsa-guides.php';

    // Plano físico DALSA: persistente y conectado al stock por lote.
    // La ruta principal conserva el nombre usado por el menú existente.
    Route::get('/dalsa/warehouse-map', [DalsaWarehouseMapController::class, 'index'])
        ->name('dalsa.warehouse-map');

    // Endpoints del plano DALSA (todos protegidos por middleware auth).
    Route::prefix('dalsa/warehouse-map')
        ->name('dalsa.warehouse-map.')
        ->controller(DalsaWarehouseMapController::class)
        ->group(function () {
            Route::get('/data', 'data')->name('data');
            Route::post('/pallets', 'store')->name('pallets.store');
            Route::put('/pallets/{pallet}', 'update')->whereNumber('pallet')->name('pallets.update');
            Route::delete('/pallets/{pallet}', 'destroy')->whereNumber('pallet')->name('pallets.destroy');
            Route::post('/pallets/{pallet}/assignments', 'assign')->whereNumber('pallet')->name('assignments.store');
            Route::delete('/pallets/{pallet}/assignments/{detail}', 'unassign')
                ->whereNumber('pallet')->whereNumber('detail')->name('assignments.destroy');
        });

    // Inteligencia Comercial (dashboard y matriz de prioridad, solo lectura).
    Route::get('/inteligencia-comercial', [CommercialIntelligenceController::class, 'index'])
        ->name('commercial-intelligence.index');
    Route::get('/inteligencia-comercial/pdf', [CommercialIntelligenceController::class, 'exportPdf'])
        ->name('commercial-intelligence.pdf');
    Route::get('/inteligencia-comercial/excel', [CommercialIntelligenceController::class, 'exportExcel'])
        ->name('commercial-intelligence.excel');
    Route::post('/inteligencia-comercial/analisis-ia', [AICommercialAnalysisController::class, 'analyze'])
        ->name('commercial-intelligence.ai');

    Route::get('/products/proyectado', [ProductController::class, 'proyectado'])
        ->name('products.proyectado');

    Route::resource('products', ProductController::class);

    Route::resource('clients', ClientController::class);

    Route::resource('categories', CategoryController::class);


    // IMPORTAR PEDIDO PDF
Route::get(
    '/orders/import-pdf',
    [OrderController::class, 'importPdf']
)->name('orders.importPdf');

Route::post(
    '/orders/import-pdf/preview',
    [OrderController::class, 'previewPdf']
)->name('orders.importPdf.preview.process');

Route::post(
    '/orders/import-pdf/store',
    [OrderController::class, 'storeImportPdf']
)->name('orders.importPdf.store');

Route::get(
    '/orders/import-pdf/product-search',
    [OrderController::class, 'buscarProductoImportacion']
)->name('orders.importPdf.productSearch');

Route::get(
    '/orders/import-pdf/preview',
    [OrderController::class, 'showImportPdfPreview']
)->name('orders.importPdf.preview');
    
    // ÓRDENES
    Route::resource('orders', OrderController::class);

    // Comparación visual TSI vs DISTAN (requiere sesión en DISTAN)
    Route::get('/comparar-pedidos-tsi', function () {
        $orders = \App\Models\Order::where('estado', '!=', 'COMPLETO')
            ->latest()
            ->get();

        return view('orders.comparar-tsi', compact('orders'));
    })->name('orders.comparar-tsi');



    Route::get('/warehouse-map', [WarehouseMapController::class, 'index'])
        ->name('warehouse.map');

    Route::get('/warehouse-map/locations', [WarehouseMapController::class, 'locations'])
        ->name('warehouse.locations');

    /*
    |--------------------------------------------------------------------------
    | PROFILE
    |--------------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | ÓRDENES
    |--------------------------------------------------------------------------
    */
    Route::post('/orders/{order}/add-product', [OrderController::class, 'addProduct'])->name('orders.addProduct');
    Route::put('/order-details/{detail}', [OrderController::class, 'updateDetail'])->name('orders.updateDetail');
    // Asignación manual de reservas LOCAL por lote y ubicación desde orders.edit.
    Route::get('/order-details/{detail}/local-reservation-stocks', [OrderController::class, 'localReservationStocks'])
        ->whereNumber('detail')
        ->name('orders.localReservationStocks');
    Route::post('/order-details/{detail}/local-reservations', [OrderController::class, 'saveLocalReservations'])
        ->whereNumber('detail')
        ->name('orders.saveLocalReservations');
    Route::delete('/order-details/{detail}', [OrderController::class, 'destroyDetail'])->name('orders.details.destroy');

    Route::post('/orders/{order}/import', [OrderController::class,'importCsv'])->name('orders.import');
    Route::get('/orders/{order}/pdf', [OrderController::class,'pdf'])->name('orders.pdf');

    Route::get('/orders/{order}/operario', [OrderController::class, 'operario'])->name('orders.operario');
    Route::post('/orders/{order}/cerrar', [OrderPreparationController::class, 'closeFromOrders'])->name('orders.cerrar');

    Route::get('/pedidos', [OrderController::class, 'pedidos'])->name('pedidos.index');
    Route::get('/historial', [OrderController::class, 'historial'])->name('orders.historial');

    /*
    |--------------------------------------------------------------------------
    | BULTOS
    |--------------------------------------------------------------------------
    */
    Route::post('/orders/{order}/bultos', [OrderController::class, 'crearBulto'])->name('bultos.crear');
    Route::post('/bultos/{bulto}/agregar', [OrderController::class, 'agregarABulto'])->name('bultos.agregar');
    Route::delete('/bulto-detalle/{detalle}', [OrderController::class, 'eliminarDeBulto'])->name('bultos.eliminar');

    /*
    |--------------------------------------------------------------------------
    | INVENTARIO
    |--------------------------------------------------------------------------
    */
    Route::get('/inventario', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventario/{id}', [InventoryController::class, 'show']);
    Route::post('/inventario/add/{id}', [InventoryController::class, 'add'])->name('inventory.add');
    Route::post('/inventario/store', [InventoryController::class, 'store'])->name('inventory.store');

    /*
    |--------------------------------------------------------------------------
    | API PRODUCTO
    |--------------------------------------------------------------------------
    */
    Route::get('/api/producto/{codigo}', function ($codigo) {
        return \App\Models\Product::where('barcode', $codigo)
            ->orWhere('sku', $codigo)
            ->first();
    });

    /*
    |--------------------------------------------------------------------------
    | OPERARIO
    |--------------------------------------------------------------------------
    */
    Route::get('/operario', function () {
        return view('operario.index');
    })->name('operario');

    /*
    |--------------------------------------------------------------------------
    | USUARIOS
    |--------------------------------------------------------------------------
    */
    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
    Route::get('/usuarios/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::middleware(['auth'])->group(function () {

    // Agregar dentro del grupo Route::middleware('auth')->group(function () { ... })
    Route::get('/planificacion-demanda', [\App\Http\Controllers\DemandForecastController::class, 'index'])
        ->name('demand-forecast.index');
    Route::put('/planificacion-demanda/productos/{product}/configuracion', [\App\Http\Controllers\DemandForecastController::class, 'updateSettings'])
        ->name('demand-forecast.settings');

    /*
    |--------------------------------------------------------------------------
    | CONTEO FÍSICO (inventario físico con historial de diferencias)
    |--------------------------------------------------------------------------
    */
    Route::get('/conteo-fisico', [StockCountController::class, 'index'])->name('stockcount.index');
    Route::post('/conteo-fisico/nuevo', [StockCountController::class, 'create'])->name('stockcount.nuevo');
    Route::get('/conteo-fisico/{stockcount}/captura', [StockCountController::class, 'captura'])->name('stockcount.captura');
    Route::post('/conteo-fisico/{stockcount}/guardar', [StockCountController::class, 'guardarCaptura'])->name('stockcount.guardar');
    Route::get('/conteo-fisico/{stockcount}', [StockCountController::class, 'show'])->name('stockcount.show');

    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('users.index'); });

  
    Route::get('/control-etiquetas', [InventoryController::class, 'controlEtiquetas']);
    Route::post('/control-etiquetas/store', [InventoryController::class, 'storeMovimiento']);
    Route::post('/inventario/salida/{id}', [InventoryController::class, 'salida']);
    Route::post('/inventario/add/{id}', [InventoryController::class, 'add']);

    Route::get('/control-stickers', [InventoryController::class, 'controlStickers']);
    Route::get('/control-precintos', [InventoryController::class, 'controlPrecintos']);

    /*
|--------------------------------------------------------------------------
| PREPARACIÓN DE PEDIDOS
|--------------------------------------------------------------------------
*/


Route::prefix('preparation')
    ->name('preparation.')
    ->controller(OrderPreparationController::class)
    ->group(function () {

        // Bandeja
        Route::get('/', 'index')
            ->name('index');

        // Monitor de preparación: pedidos activos
        Route::get('/monitor', [PreparationMonitorController::class, 'index'])
            ->name('monitor');

        // Histórico de pedidos cerrados
        Route::get('/monitor/historico', [PreparationMonitorController::class, 'history'])
            ->name('monitor.history');

        // Detalle de un pedido cerrado
        Route::get('/monitor/historico/{order}', [PreparationMonitorController::class, 'historyShow'])
            ->whereNumber('order')
            ->name('monitor.history.show');

        // Comparativo de tiempos por producto y edición del tiempo estándar
        Route::get('/monitor/tiempos-producto', [ProductPreparationTimesController::class, 'index'])
            ->name('monitor.product-times');

        // Reporte PDF individual por operario
        Route::get('/monitor/tiempos-producto/operario/{user}/pdf', [ProductPreparationTimesController::class, 'operatorReport'])
            ->whereNumber('user')
            ->name('monitor.product-times.operator-report');
        Route::put('/monitor/tiempos-producto/{product}/estandar', [ProductPreparationTimesController::class, 'updateStandard'])
            ->whereNumber('product')
            ->name('monitor.product-times.standard');

        // Avance de preparación para sincronización en vivo en las vistas de pedidos
        Route::get('/orders/{order}/preparation-progress', [\App\Http\Controllers\OrderInformationMigrationController::class, 'progress'])
            ->whereNumber('order')
            ->name('orders.preparation.progress');

        // Asistente de preparación
        Route::get('/{order}', 'show')
            ->whereNumber('order')
            ->name('show');

        // Acciones del asistente
        Route::post('/detail/{detail}/confirm-information', 'confirmInformation')
            ->name('confirmInformation');

        Route::post('/detail/{detail}/migrate-confirmed-information', [\App\Http\Controllers\OrderInformationMigrationController::class, 'migrate'])
            ->name('migrateConfirmedInformation');

        // Reservar existencias por lote y ubicación siguiendo FEFO.
        Route::post('/{order}/reserve', 'reserveOrder')
            ->whereNumber('order')
            ->name('reserve');

        // Confirmar la salida física del pedido y descontar las existencias.
        Route::post('/{order}/confirm-dispatch', 'confirmDispatch')
            ->whereNumber('order')
            ->name('confirmDispatch');

        Route::post('/detail/{detail}/save', 'save')
            ->name('save');

        Route::post('/detail/{detail}/skip', 'skip')
            ->name('skip');

        Route::post('/detail/{detail}/not-found', 'notFound')
            ->name('notFound');

        // Finalizar preparación
        Route::post('/{order}/finish', 'finish')
            ->whereNumber('order')
            ->name('finish');
    });
 
});

require __DIR__.'/auth.php';
