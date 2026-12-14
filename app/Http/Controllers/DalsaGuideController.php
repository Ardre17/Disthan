<?php

namespace App\Http\Controllers;

use App\Models\{DalsaGuide, DalsaGuideDetail, DalsaStock, DalsaStockMovement, Product};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DalsaGuideController extends Controller
{
    public function index()
    {
        $guides = DalsaGuide::withCount('details')->latest('fecha')->latest('id')->paginate(15);
        $stocks = DalsaStock::with('product')->where('cantidad_actual', '>', 0)->orderBy('product_id')->get();
        $totalCajas = $stocks->sum('cantidad_actual');

        return view('dalsa.guides.index', compact('guides', 'stocks', 'totalCajas'));
    }

    public function create(Request $r)
    {
        $tipo = strtoupper($r->query('tipo', 'ENTRADA'));
        abort_unless(in_array($tipo, ['ENTRADA', 'SALIDA']), 404);

        $tiposMercaderia = ['NORMAL', 'EXPORTACION', 'MATERIA_PRIMA'];

        // Mapa de stock por producto y clasificación. Se usa tanto para filtrar
        // el selector como para mostrar la disponibilidad de cada producto.
        $stockByProductType = DalsaStock::query()
            ->where('cantidad_actual', '>', 0)
            ->get(['product_id', 'tipo_mercaderia', 'cantidad_actual'])
            ->groupBy('product_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [
                $row->tipo_mercaderia => (float) $row->cantidad_actual,
            ])->all())
            ->all();

        if ($tipo === 'SALIDA') {
            $products = Product::where('activo', true)
                ->whereIn('id', array_keys($stockByProductType))
                ->orderBy('nombre')
                ->get(['id', 'sku', 'nombre']);
        } else {
            $products = Product::where('activo', true)->orderBy('nombre')->get(['id', 'sku', 'nombre']);
        }

        return view('dalsa.guides.create', compact(
            'tipo', 'products', 'tiposMercaderia', 'stockByProductType'
        ));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'tipo' => 'required|in:ENTRADA,SALIDA',
            'fecha' => 'required|date',
            'descripcion' => 'nullable|string|max:1000',
            'destino' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string|max:2000',
            'detalles' => 'required|array|min:1',
            'detalles.*.product_id' => 'required|integer|exists:products,id',
            'detalles.*.tipo_mercaderia' => 'required|in:NORMAL,EXPORTACION,MATERIA_PRIMA',
            'detalles.*.cantidad' => 'required|numeric|gt:0|max:99999999',
        ]);

        $guide = DB::transaction(function () use ($d) {
            // En SALIDA, comprobar disponibilidad por producto + tipo. Se agrupan
            // líneas repetidas para evitar que dos renglones excedan el mismo saldo.
            if ($d['tipo'] === 'SALIDA') {
                $requested = collect($d['detalles'])->groupBy(
                    fn ($line) => $line['product_id'].'|'.$line['tipo_mercaderia']
                );

                foreach ($requested as $key => $lines) {
                    [$productId, $tipoMercaderia] = explode('|', $key, 2);
                    $stock = DalsaStock::where('product_id', $productId)
                        ->where('tipo_mercaderia', $tipoMercaderia)
                        ->lockForUpdate()
                        ->first();

                    $available = (float) ($stock->cantidad_actual ?? 0);
                    $requestedQty = (float) $lines->sum(fn ($line) => $line['cantidad']);

                    if (!$stock || $available <= 0 || $requestedQty > $available) {
                        $product = Product::find($productId);
                        throw ValidationException::withMessages([
                            'stock' => 'Stock insuficiente para '.($product->nombre ?? 'producto')
                                .' / '.$tipoMercaderia.'. Disponible: '.$available.' cajas; solicitado: '.$requestedQty.'.',
                        ]);
                    }
                }
            }

            $id = (int) DalsaGuide::max('id') + 1;
            $g = DalsaGuide::create([
                'numero' => ($d['tipo'] === 'ENTRADA' ? 'D-ENT-' : 'D-SAL-')
                    .now()->format('Ymd').'-'.str_pad($id, 5, '0', STR_PAD_LEFT),
                'tipo' => $d['tipo'],
                'fecha' => $d['fecha'],
                'descripcion' => $d['descripcion'] ?? null,
                'destino' => $d['tipo'] === 'SALIDA' ? ($d['destino'] ?: 'Almacén central') : null,
                'estado' => 'BORRADOR',
                'observaciones' => $d['observaciones'] ?? null,
            ]);

            foreach ($d['detalles'] as $line) {
                $g->details()->create($line);
            }

            return $g;
        });

        return redirect()->route('dalsa.guides.show', $guide)
            ->with('success', 'Borrador creado. Confirma la guía para afectar el inventario.');
    }

    public function show(DalsaGuide $guide)
    {
        $guide->load(['details.product', 'stockMovements']);
        return view('dalsa.guides.show', compact('guide'));
    }

    public function confirm(DalsaGuide $guide)
    {
        DB::transaction(function () use ($guide) {
            $g = DalsaGuide::whereKey($guide->id)->lockForUpdate()->firstOrFail();

            if ($g->estado !== 'BORRADOR') {
                throw ValidationException::withMessages(['guide' => 'La guía ya fue procesada o no está en borrador.']);
            }

            $lines = DalsaGuideDetail::where('dalsa_guide_id', $g->id)->orderBy('id')->get();
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['guide' => 'La guía no contiene detalles.']);
            }

            foreach ($lines as $line) {
                $stock = DalsaStock::where('product_id', $line->product_id)
                    ->where('tipo_mercaderia', $line->tipo_mercaderia)
                    ->lockForUpdate()
                    ->first();

                if (!$stock) {
                    if ($g->tipo === 'SALIDA') {
                        $product = Product::find($line->product_id);
                        throw ValidationException::withMessages([
                            'stock' => 'No existe inventario para '.($product->nombre ?? 'producto')
                                .' / '.$line->tipo_mercaderia.'.',
                        ]);
                    }

                    $stock = DalsaStock::create([
                        'product_id' => $line->product_id,
                        'tipo_mercaderia' => $line->tipo_mercaderia,
                        'cantidad_actual' => 0,
                    ]);
                }

                $old = (float) $stock->cantidad_actual;
                $qty = (float) $line->cantidad;

                if ($g->tipo === 'SALIDA' && $qty > $old) {
                    $p = Product::find($line->product_id);
                    throw ValidationException::withMessages([
                        'stock' => 'Stock insuficiente para '.($p->nombre ?? 'producto')
                            .' / '.$line->tipo_mercaderia.'. Disponible: '.$old.' cajas.',
                    ]);
                }

                $new = $g->tipo === 'ENTRADA' ? $old + $qty : $old - $qty;
                $stock->cantidad_actual = $new;
                $stock->save();

                DalsaStockMovement::create([
                    'dalsa_guide_id' => $g->id,
                    'dalsa_guide_detail_id' => $line->id,
                    'product_id' => $line->product_id,
                    'tipo_mercaderia' => $line->tipo_mercaderia,
                    'tipo' => $g->tipo,
                    'cantidad' => $qty,
                    'saldo_post' => $new,
                ]);
            }

            $g->estado = 'CONFIRMADA';
            $g->save();
        });

        return redirect()->route('dalsa.guides.show', $guide)
            ->with('success', 'Guía confirmada. Stock y Kardex actualizados.');
    }

    public function kardex(Request $r)
    {
        $q = DalsaStockMovement::with(['guide', 'product']);
        if ($r->filled('product_id')) $q->where('product_id', $r->product_id);
        if ($r->filled('tipo_mercaderia')) $q->where('tipo_mercaderia', $r->tipo_mercaderia);

        $movements = $q->latest()->paginate(30)->withQueryString();
        $products = Product::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        return view('dalsa.guides.kardex', compact('movements', 'products'));
    }

    public function print(DalsaGuide $guide)
    {
        $guide->load('details.product');
        return view('dalsa.guides.print', compact('guide'));
    }
}
