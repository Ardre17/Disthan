<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\WarehouseStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AlmacenExteriorController extends Controller
{
    private const DIAS_ALERTA = 30;

    /** Plano: etiqueta => [columna 1..11, fila visual 1..14]. */
    private function plano(): array
    {
        $plano = [];
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'] as $i => $letra) {
            $plano["{$letra}1-01"] = [$i + 1, 1];
            $plano["{$letra}2-01"] = [$i + 1, 2];
        }
        // En la columna L de la fila 2 la imagen muestra J2-01.
        $plano['K1-01'] = [10, 1];
        $plano['J2-01'] = [10, 2];

        // Fila 4 (la columna D queda vacía).
        foreach (['A' => 1, 'B' => 2, 'C' => 3, 'D' => 5, 'E' => 6, 'F' => 7, 'G' => 8, 'H' => 9] as $letra => $col) {
            $plano["{$letra}4-01"] = [$col, 4];
        }
        foreach ([7 => 6, 8 => 7, 11 => 10, 12 => 11, 13 => 12, 14 => 13] as $num => $fila) {
            $plano["J{$num}-01"] = [9, $fila];
        }
        foreach ([4 => 3, 5 => 4, 6 => 5, 8 => 7, 9 => 8, 10 => 9, 11 => 10, 12 => 11, 13 => 12] as $num => $fila) {
            $plano["K{$num}-01"] = [11, $fila];
        }
        // Paletas adicionales: bajo H4, junto a K1/J2, bajo J14 y bajo K13.
        $plano['J5-01'] = [9, 5];
        $plano['L1-01'] = [11, 1];
        $plano['L2-01'] = [11, 2];
        $plano['J15-01'] = [9, 14];
        $plano['K14-01'] = [11, 13];

        $plano['J15-02'] = [10, 14];
        $plano['K15-03'] = [11, 14];

        return $plano;
    }

    private function asegurarPlanoBase(): void
    {
        $base = [];
        $nueva = fn (array $datos) => $datos + [
            'estado' => 'LIBRE', 'activo' => true, 'created_at' => now(), 'updated_at' => now(),
        ];

        foreach ([1, 2] as $nivel) {
            foreach (array_keys($this->plano()) as $etiqueta) {
                preg_match('/^([A-Z])(\d+)-(\d+)$/', $etiqueta, $m);
                $base[] = $nueva([
                    'codigo' => "EX-N{$nivel}-{$etiqueta}",
                    'nombre' => "Nivel {$nivel} · {$etiqueta}",
                    'zona' => 'Sector A - Racks',
                    'tipo' => 'PALETA',
                    'nivel' => $nivel,
                    'fila' => $m[1],
                    'espacio' => (int) $m[2],
                    'slot' => (int) $m[3],
                ]);
            }
            $base[] = $nueva([
                'codigo' => "EX-N{$nivel}-SECTOR-C",
                'nombre' => "Sector C · Nivel {$nivel}",
                'zona' => 'Sector C',
                'tipo' => 'AREA',
                'nivel' => $nivel,
                'fila' => 'S',
                'espacio' => 1,
                'slot' => 1,
            ]);
        }

        // Solo inserta lo que falta: no pisa estados ni fechas existentes.
        DB::table('almacen_exterior_ubicaciones')->insertOrIgnore($base);
    }

    public function index(): View
    {
        $this->asegurarPlanoBase();

        $filas = DB::table('almacen_exterior_ubicaciones')
            ->where('activo', true)
            ->where('codigo', 'like', 'EX-%')
            ->get();

        $existencias = DB::table('almacen_exterior_existencias as e')
            ->leftJoin('products as p', 'p.id', '=', 'e.product_id')
            ->where('e.cantidad', '>', 0)
            ->orderBy('e.id')
            ->get(['e.*', 'p.nombre as product_nombre', 'p.sku as product_sku'])
            ->groupBy('ubicacion_id');

        $hoy = now('America/Lima')->toDateString();
        $limite = now('America/Lima')->addDays(self::DIAS_ALERTA)->toDateString();

        $ubicaciones = $filas->map(function ($u) use ($existencias, $limite) {
            $items = $existencias->get($u->id, collect());
            $vence = $items->contains(fn ($e) => $e->fecha_vencimiento && $e->fecha_vencimiento <= $limite);

            $u->visual = $items->isEmpty() ? 'libre'
                : ($vence ? 'alerta' : ($u->estado === 'PARCIAL' ? 'parcial' : 'ocupado'));
            $u->etiqueta = preg_replace('/^EX-N\d-/', '', $u->codigo);
            $u->total = (float) $items->sum('cantidad');
            $u->items = $items->map(fn ($e) => [
                'id' => $e->id,
                'tipo_item' => $e->tipo_item,
                'product_id' => $e->product_id,
                'nombre' => $e->product_nombre ?? $e->descripcion ?? 'Sin descripción',
                'sku' => $e->product_sku,
                'descripcion' => $e->descripcion,
                'unidad' => $e->unidad ?: 'u.',
                'cantidad' => (float) $e->cantidad,
                'lote' => $e->lote,
                'fecha_vencimiento' => $e->fecha_vencimiento,
                'observaciones' => $e->observaciones,
            ])->values();

            return $u;
        })->keyBy('codigo');

        $ocupados = $ubicaciones->where('visual', '!=', 'libre')->count();
        $resumen = [
            'ubicaciones' => $ubicaciones->count(),
            'ocupadas' => $ocupados,
            'libres' => $ubicaciones->count() - $ocupados,
            'productos' => $existencias->flatten(1)->pluck('product_id')->filter()->unique()->count(),
            'alertas' => $ubicaciones->where('visual', 'alerta')->count(),
        ];

        $historial = DB::table('almacen_exterior_movimientos as m')
            ->leftJoin('products as p', 'p.id', '=', 'm.product_id')
            ->leftJoin('users as us', 'us.id', '=', 'm.user_id')
            ->orderByDesc('m.id')
            ->limit(500)
            ->get(['m.*', 'p.nombre as product_nombre', 'us.name as usuario'])
            ->map(fn ($m) => [
                'ubicacion_id' => $m->ubicacion_destino_id ?? $m->ubicacion_origen_id,
                'tipo' => $m->tipo_movimiento,
                'nombre' => $m->product_nombre ?? $m->descripcion,
                'cantidad' => (float) $m->cantidad,
                'lote' => $m->lote,
                'documento' => $m->documento,
                'usuario' => $m->usuario,
                'fecha' => $m->created_at ? \Carbon\Carbon::parse($m->created_at)->format('d/m/Y H:i') : '',
            ]);

        $products = Product::where('activo', true)->orderBy('nombre')
            ->get(['id', 'nombre', 'sku', 'stock', 'lote', 'fecha_vencimiento']);

        $plano = $this->plano();

        return view('warehouse.exterior.index', compact(
            'ubicaciones', 'resumen', 'historial', 'products', 'plano', 'hoy', 'limite'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('warehouse.exterior.index')
            ->with('error', 'El plano físico ya está precargado. Selecciona un espacio del mapa.');
    }

    /** Guarda las partidas de una ubicación. No modifica products.stock. */
    public function assign(Request $request, int $ubicacion): RedirectResponse
    {
        $this->soloAdmin();

        $data = $request->validate([
            'partidas' => ['nullable', 'array'],
            'partidas.*.id' => ['nullable', 'integer'],
            'partidas.*.tipo_item' => ['required', 'in:PRODUCTO_TERMINADO,MATERIA_PRIMA,SUMINISTRO'],
            'partidas.*.product_id' => ['nullable', 'required_if:partidas.*.tipo_item,PRODUCTO_TERMINADO', 'integer', 'exists:products,id'],
            'partidas.*.descripcion' => ['nullable', 'required_unless:partidas.*.tipo_item,PRODUCTO_TERMINADO', 'string', 'max:200'],
            'partidas.*.unidad' => ['nullable', 'string', 'max:20'],
            'partidas.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'partidas.*.lote' => ['nullable', 'required_if:partidas.*.tipo_item,PRODUCTO_TERMINADO', 'string', 'max:100'],
            'partidas.*.fecha_vencimiento' => ['nullable', 'date'],
            'partidas.*.observaciones' => ['nullable', 'string', 'max:500'],
            'parcial' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($ubicacion, $data) {
            $u = $this->bloquear($ubicacion);
            $actuales = DB::table('almacen_exterior_existencias')
                ->where('ubicacion_id', $u->id)->where('cantidad', '>', 0)
                ->lockForUpdate()->get()->keyBy('id');
            $aumentados = [];

            foreach ($data['partidas'] ?? [] as $p) {
                $cambios = [
                    'cantidad' => round((float) $p['cantidad'], 2),
                    'lote' => $p['lote'] ?? null,
                    'fecha_vencimiento' => $p['fecha_vencimiento'] ?? null,
                    'observaciones' => $p['observaciones'] ?? null,
                    'updated_at' => now(),
                ];

                if (!empty($p['id'])) {
                    $row = $actuales->pull((int) $p['id']);
                    if (!$row) {
                        throw ValidationException::withMessages([
                            'partidas' => 'La ubicación cambió mientras la editabas. Vuelve a intentarlo.',
                        ]);
                    }
                    DB::table('almacen_exterior_existencias')->where('id', $row->id)->update($cambios);
                    $dif = round($cambios['cantidad'] - (float) $row->cantidad, 2);
                    $row->lote = $cambios['lote'];
                } else {
                    $esProducto = $p['tipo_item'] === 'PRODUCTO_TERMINADO';
                    $nuevo = $cambios + [
                        'ubicacion_id' => $u->id,
                        'tipo_item' => $p['tipo_item'],
                        'product_id' => $esProducto ? (int) $p['product_id'] : null,
                        'descripcion' => $esProducto ? null : $p['descripcion'],
                        'unidad' => $esProducto ? 'u.' : ($p['unidad'] ?? 'u.'),
                        'created_at' => now(),
                    ];
                    $id = DB::table('almacen_exterior_existencias')->insertGetId($nuevo);
                    $row = (object) ($nuevo + ['id' => $id]);
                    $dif = $cambios['cantidad'];
                }

                if ($dif != 0) {
                    $this->movimiento($u->id, $row, $dif, $cambios['cantidad']);
                }
                if ($dif > 0 && $row->product_id) {
                    $aumentados[$row->product_id] = true;
                }
            }

            // Lo que se quitó queda en cero (se conserva para el historial).
            foreach ($actuales as $row) {
                $this->vaciarFila($u->id, $row);
            }

            $this->validarStock(array_keys($aumentados));
            $this->actualizarEstado($u->id, !empty($data['parcial']));
        });

        return redirect()->route('warehouse.exterior.index')->with('success', 'Partidas guardadas correctamente.');
    }

    public function retirar(Request $request, int $ubicacion): RedirectResponse
    {
        $this->soloAdmin();

        $data = $request->validate([
            'existencia_id' => ['required', 'integer'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'documento' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($ubicacion, $data) {
            $u = $this->bloquear($ubicacion);
            $row = DB::table('almacen_exterior_existencias')
                ->where('id', $data['existencia_id'])->where('ubicacion_id', $u->id)
                ->lockForUpdate()->first();
            $cantidad = round((float) $data['cantidad'], 2);

            if (!$row || $cantidad <= 0 || $cantidad > (float) $row->cantidad) {
                throw ValidationException::withMessages(['cantidad' => 'La cantidad a retirar supera el saldo de la partida.']);
            }

            $saldo = round((float) $row->cantidad - $cantidad, 2);
            DB::table('almacen_exterior_existencias')->where('id', $row->id)
                ->update(['cantidad' => $saldo, 'updated_at' => now()]);
            $this->movimiento($u->id, $row, -$cantidad, $saldo, $data['documento'] ?? null);
            $this->actualizarEstado($u->id, $u->estado === 'PARCIAL');
        });

        return redirect()->route('warehouse.exterior.index')->with('success', 'Mercadería retirada.');
    }

    public function clear(int $ubicacion): RedirectResponse
    {
        $this->soloAdmin();

        DB::transaction(function () use ($ubicacion) {
            $u = $this->bloquear($ubicacion);
            DB::table('almacen_exterior_existencias')
                ->where('ubicacion_id', $u->id)->where('cantidad', '>', 0)
                ->lockForUpdate()->get()
                ->each(fn ($row) => $this->vaciarFila($u->id, $row));
            $this->actualizarEstado($u->id, false);
        });

        return redirect()->route('warehouse.exterior.index')->with('success', 'Ubicación vaciada.');
    }

    private function soloAdmin(): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
    }

    private function bloquear(int $id): object
    {
        $u = DB::table('almacen_exterior_ubicaciones')->where('id', $id)->lockForUpdate()->first();
        abort_unless($u, 404);

        return $u;
    }

    private function vaciarFila(int $ubicacionId, object $row): void
    {
        DB::table('almacen_exterior_existencias')->where('id', $row->id)
            ->update(['cantidad' => 0, 'updated_at' => now()]);
        $this->movimiento($ubicacionId, $row, -(float) $row->cantidad, 0);
    }

    private function movimiento(int $ubicacionId, object $row, float $dif, float $saldo, ?string $documento = null): void
    {
        DB::table('almacen_exterior_movimientos')->insert([
            'existencia_id' => $row->id,
            'tipo_item' => $row->tipo_item,
            'product_id' => $row->product_id,
            'raw_material_id' => $row->raw_material_id ?? null,
            'descripcion' => $row->descripcion ?? null,
            'unidad' => $row->unidad ?? 'u.',
            'lote' => $row->lote,
            'ubicacion_origen_id' => $dif < 0 ? $ubicacionId : null,
            'ubicacion_destino_id' => $dif > 0 ? $ubicacionId : null,
            'tipo_movimiento' => $dif > 0 ? 'INGRESO' : 'SALIDA',
            'cantidad' => abs($dif),
            'stock_anterior' => $saldo - $dif,
            'stock_posterior' => $saldo,
            'documento' => $documento,
            'user_id' => auth()->id(),
            'created_at' => now(),
        ]);
    }

    /** Almacén principal + exterior no pueden superar el stock global. */
    private function validarStock(array $productIds): void
    {
        foreach ($productIds as $productId) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $principal = (float) WarehouseStock::where('product_id', $productId)->sum('cantidad');
            $exterior = (float) DB::table('almacen_exterior_existencias')->where('product_id', $productId)->sum('cantidad');

            if ($principal + $exterior > (float) $product->stock + 0.000001) {
                $libre = max(0, (float) $product->stock - $principal);
                throw ValidationException::withMessages([
                    'partidas' => "{$product->nombre}: solo hay {$libre} u. del stock disponibles para el almacén exterior.",
                ]);
            }
        }
    }

    private function actualizarEstado(int $ubicacionId, bool $parcial): void
    {
        $hay = DB::table('almacen_exterior_existencias')
            ->where('ubicacion_id', $ubicacionId)->where('cantidad', '>', 0)->exists();

        DB::table('almacen_exterior_ubicaciones')->where('id', $ubicacionId)->update([
            'estado' => $hay ? ($parcial ? 'PARCIAL' : 'OCUPADO') : 'LIBRE',
            'updated_at' => now(),
        ]);
    }
}
