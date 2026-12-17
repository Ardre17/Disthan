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
        abort_unless(in_array($tipo, ['ENTRADA', 'SALIDA'], true), 404);

        $tiposMercaderia = ['NORMAL', 'EXPORTACION', 'MATERIA_PRIMA'];
        $products = Product::where('activo', true)->orderBy('nombre')->get(['id', 'sku', 'nombre']);

        // Para salidas se selecciona una fila de stock concreta: producto + clasificación + lote.
        $stocks = DalsaStock::with('product')
            ->where('cantidad_actual', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('activo', true))
            ->orderBy('product_id')
            ->orderBy('tipo_mercaderia')
            ->orderBy('lote')
            ->get();

        // Preparar los datos para JavaScript aquí, evitando expresiones PHP complejas dentro de @json.
        $stockOptions = $stocks->map(function ($s) {
            $product = $s->product;
            return [
                'id' => $s->id,
                'label' => trim(($product && $product->sku ? $product->sku . ' · ' : '') . ($product->nombre ?? 'Producto'))
                    . ' — ' . str_replace('_', ' ', $s->tipo_mercaderia)
                    . ' — Lote ' . $s->lote
                    . ' — ' . number_format((float) $s->cantidad_actual, 2) . ' cajas',
                'available' => (float) $s->cantidad_actual,
                'expiry' => $s->fecha_vencimiento
                    ? $s->fecha_vencimiento->format('Y-m-d')
                    : '',
            ];
        })->values();

        $productOptions = $products->map(function ($p) {
            return [
                'id' => $p->id,
                'label' => trim(($p->sku ? $p->sku . ' · ' : '') . $p->nombre),
            ];
        })->values();

        return view('dalsa.guides.create', compact(
            'tipo', 'products', 'tiposMercaderia', 'stocks', 'stockOptions', 'productOptions'
        ));
    }

    public function store(Request $r)
    {
        $rules = [
            'tipo' => 'required|in:ENTRADA,SALIDA',
            'fecha' => 'required|date',
            'descripcion' => 'nullable|string|max:1000',
            'destino' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string|max:2000',
            'detalles' => 'required|array|min:1',
            'detalles.*.cantidad' => 'required|numeric|gt:0|max:99999999',
        ];

        if ($r->input('tipo') === 'ENTRADA') {
            $rules += [
                'detalles.*.product_id' => 'required|integer|exists:products,id',
                'detalles.*.tipo_mercaderia' => 'required|in:NORMAL,EXPORTACION,MATERIA_PRIMA',
                'detalles.*.lote' => 'required|string|max:100',
                'detalles.*.fecha_vencimiento' => 'nullable|date',
            ];
        } else {
            $rules['detalles.*.dalsa_stock_id'] = 'required|integer|exists:dalsa_stock,id';
        }

        $d = $r->validate($rules);

        $guide = DB::transaction(function () use ($d) {
            $normalizedLines = [];

            foreach ($d['detalles'] as $index => $line) {
                if ($d['tipo'] === 'ENTRADA') {
                    $product = Product::whereKey($line['product_id'])
                        ->where('activo', true)
                        ->first();

                    if (!$product) {
                        throw ValidationException::withMessages([
                            "detalles.$index.product_id" => 'El producto no existe o está inactivo.',
                        ]);
                    }

                    $normalizedLines[] = [
                        'product_id' => (int) $line['product_id'],
                        'tipo_mercaderia' => $line['tipo_mercaderia'],
                        'lote' => trim($line['lote']),
                        'fecha_vencimiento' => $line['fecha_vencimiento'] ?? null,
                        'cantidad' => $line['cantidad'],
                    ];
                    continue;
                }

                $stock = DalsaStock::with('product')
                    ->whereKey($line['dalsa_stock_id'])
                    ->where('cantidad_actual', '>', 0)
                    ->lockForUpdate()
                    ->first();

                if (!$stock || !$stock->product || !$stock->product->activo) {
                    throw ValidationException::withMessages([
                        "detalles.$index.dalsa_stock_id" => 'El lote seleccionado ya no tiene stock disponible.',
                    ]);
                }

                $normalizedLines[] = [
                    'product_id' => $stock->product_id,
                    'tipo_mercaderia' => $stock->tipo_mercaderia,
                    'lote' => $stock->lote,
                    'fecha_vencimiento' => $stock->fecha_vencimiento,
                    'cantidad' => $line['cantidad'],
                ];
            }

            if ($d['tipo'] === 'SALIDA') {
                $requested = collect($d['detalles'])->groupBy('dalsa_stock_id');

                foreach ($requested as $stockId => $lines) {
                    $stock = DalsaStock::whereKey($stockId)->lockForUpdate()->first();
                    $available = (float) ($stock->cantidad_actual ?? 0);
                    $requestedQty = (float) $lines->sum(fn ($line) => $line['cantidad']);

                    if (!$stock || $requestedQty > $available) {
                        throw ValidationException::withMessages([
                            'stock' => 'Stock insuficiente para uno de los lotes seleccionados. Disponible: '
                                .$available.' cajas; solicitado: '.$requestedQty.'.',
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

            foreach ($normalizedLines as $line) {
                $g->details()->create($line);
            }

            return $g;
        });

        return redirect()->route('dalsa.guides.show', $guide)
            ->with('success', 'Borrador creado. El inventario no cambia hasta confirmar la guía.');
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
                throw ValidationException::withMessages([
                    'guide' => 'La guía ya fue procesada o no está en borrador.',
                ]);
            }

            $lines = DalsaGuideDetail::where('dalsa_guide_id', $g->id)->orderBy('id')->get();
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['guide' => 'La guía no contiene detalles.']);
            }

            // Bloquear en orden estable para reducir el riesgo de deadlocks.
            $stockIds = [];
            if ($g->tipo === 'SALIDA') {
                foreach ($lines as $line) {
                    $stock = DalsaStock::where('product_id', $line->product_id)
                        ->where('tipo_mercaderia', $line->tipo_mercaderia)
                        ->where('lote', $line->lote)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw ValidationException::withMessages([
                            'stock' => 'Ya no existe el lote '.$line->lote.' para uno de los productos de la guía.',
                        ]);
                    }
                    $stockIds[$line->id] = $stock->id;
                }

                $totals = $lines->groupBy(fn ($line) => $stockIds[$line->id]);
                foreach ($totals as $stockId => $group) {
                    $stock = DalsaStock::whereKey($stockId)->lockForUpdate()->firstOrFail();
                    $requested = (float) $group->sum('cantidad');
                    if ($requested > (float) $stock->cantidad_actual) {
                        $product = Product::find($stock->product_id);
                        throw ValidationException::withMessages([
                            'stock' => 'Stock insuficiente para '.($product->nombre ?? 'producto')
                                .' / lote '.$stock->lote.'. Disponible: '.$stock->cantidad_actual
                                .' cajas; solicitado: '.$requested.'.',
                        ]);
                    }
                }
            }

            foreach ($lines as $line) {
                $stock = DalsaStock::where('product_id', $line->product_id)
                    ->where('tipo_mercaderia', $line->tipo_mercaderia)
                    ->where('lote', $line->lote)
                    ->lockForUpdate()
                    ->first();

                if (!$stock && $g->tipo === 'ENTRADA') {
                    $stock = DalsaStock::create([
                        'product_id' => $line->product_id,
                        'tipo_mercaderia' => $line->tipo_mercaderia,
                        'lote' => $line->lote,
                        'fecha_vencimiento' => $line->fecha_vencimiento,
                        'cantidad_actual' => 0,
                    ]);
                }

                if (!$stock) {
                    throw ValidationException::withMessages([
                        'stock' => 'No se encontró el lote solicitado para descontar.',
                    ]);
                }

                // Un mismo código de lote no puede tener dos vencimientos distintos.
                $stockExpiry = $stock->fecha_vencimiento
                    ? \Illuminate\Support\Carbon::parse($stock->fecha_vencimiento)->format('Y-m-d')
                    : null;
                $lineExpiry = $line->fecha_vencimiento
                    ? \Illuminate\Support\Carbon::parse($line->fecha_vencimiento)->format('Y-m-d')
                    : null;

                if ($g->tipo === 'ENTRADA'
                    && $stockExpiry !== null
                    && $lineExpiry !== null
                    && $stockExpiry !== $lineExpiry) {
                    throw ValidationException::withMessages([
                        'lote' => 'El lote '.$line->lote.' ya existe con otra fecha de vencimiento.',
                    ]);
                }

                $old = (float) $stock->cantidad_actual;
                $qty = (float) $line->cantidad;

                if ($g->tipo === 'SALIDA' && $qty > $old) {
                    throw ValidationException::withMessages([
                        'stock' => 'Stock insuficiente en el lote '.$line->lote.'. Disponible: '.$old.' cajas.',
                    ]);
                }

                $new = $g->tipo === 'ENTRADA' ? $old + $qty : $old - $qty;
                $stock->cantidad_actual = $new;
                if ($g->tipo === 'ENTRADA' && !$stock->fecha_vencimiento && $line->fecha_vencimiento) {
                    $stock->fecha_vencimiento = $line->fecha_vencimiento;
                }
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
            ->with('success', 'Guía confirmada. Stock por lote y Kardex actualizados.');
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
