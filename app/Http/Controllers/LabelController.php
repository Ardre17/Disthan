<?php
namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\LabelMovement;
use App\Models\Sticker;
use App\Models\Caja;
use App\Models\Precinto;
use App\Models\StickerMovement;
use App\Models\CajaMovement;
use App\Models\PrecintoMovement;
use App\Models\SupplyReceipt;
use App\Models\SupplySupplier;
use App\Models\SupplyDispatchItem;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    // Constantes compartidas
    const PAISES = ['PERU','PANAMA','COSTA_RICA','BRASIL','USA'];
    const ZONAS  = ['ZONA_SUL','SANTA_LUZIA'];
    const IDIOMAS= ['ES','PT','EN'];
    const MOTIVOS= ['Producción','Despacho cliente','Exportación','Merma','Ajuste inventario','Otro'];

    public function index(Request $request)
    {
        // Catálogo consolidado: las cuatro familias de suministros se consultan
        // desde sus modelos originales, sin alterar sus procesos de despacho.
        $models = [
            'LABEL'    => [Label::class, 'labels.edit', 'labels.show'],
            'STICKER'  => [Sticker::class, 'stickers.edit', 'stickers.show'],
            'CAJA'     => [Caja::class, 'cajas.edit', 'cajas.show'],
            'PRECINTO' => [Precinto::class, 'precintos.edit', 'precintos.show'],
        ];

        $materials = [];
        $all = collect();
        foreach ($models as $type => [$class, $editRoute, $showRoute]) {
            $rows = $class::where('activo', true)->orderBy('nombre')->get();
            foreach ($rows as $row) {
                $stock = (float) ($row->stock_actual ?? 0);
                $minimum = (float) ($row->stock_minimo ?? 0);
                $estado = $stock <= 0 ? 'AGOTADO' : ($stock <= $minimum ? 'STOCK BAJO' : 'DISPONIBLE');

                $materials[] = [
                    'id' => $row->id,
                    'tipo' => $type,
                    'nombre' => $row->nombre,
                    'stock' => $stock,
                    'minimo' => $minimum,
                    'estado' => $estado,
                    'detalle' => $type === 'LABEL'
                        ? trim(($row->idioma ?? '') . ' ' . ($row->pais ?? $row->zona ?? '') . ' ' . ($row->formato ?? ''))
                        : ($row->idioma ?? $row->color ?? $row->tipo ?? ''),
                    'edit_url' => route($editRoute, $row),
                    'show_url' => route($showRoute, $row),
                ];
            }
        }
        $all = collect($materials);

        // Normalizar filtros para que la vista siempre reciba valores válidos.
        $filterTipo = strtoupper((string) $request->input('tipo', 'TODOS'));
        $filterEstado = strtoupper((string) $request->input('estado', 'TODOS'));
        $search = trim((string) $request->input('search', ''));

        $tiposValidos = ['TODOS', 'LABEL', 'STICKER', 'CAJA', 'PRECINTO'];
        $estadosValidos = ['TODOS', 'DISPONIBLE', 'STOCK BAJO', 'AGOTADO'];
        if (!in_array($filterTipo, $tiposValidos, true)) {
            $filterTipo = 'TODOS';
        }
        if (!in_array($filterEstado, $estadosValidos, true)) {
            $filterEstado = 'TODOS';
        }

        $filtered = $all;
        if ($filterTipo !== 'TODOS') {
            $filtered = $filtered->where('tipo', $filterTipo);
        }
        if ($filterEstado !== 'TODOS') {
            $filtered = $filtered->where('estado', $filterEstado);
        }
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(fn ($m) =>
                str_contains(mb_strtolower($m['nombre']), $needle) ||
                str_contains(mb_strtolower($m['detalle']), $needle)
            );
        }

        $total = $all->count();
        $totalStock = $all->sum('stock');
        $stockBajo = $all->where('estado', 'STOCK BAJO')->count();
        $agotadas = $all->where('estado', 'AGOTADO')->count();
        $disponibles = $all->where('estado', 'DISPONIBLE')->count();

        // Historial unificado de los cuatro kardex existentes.
        $movementSets = [
            ['ETIQUETA', LabelMovement::with('label')->latest()->take(50)->get(), 'label'],
            ['STICKER', StickerMovement::with('sticker')->latest()->take(50)->get(), 'sticker'],
            ['CAJA', CajaMovement::with('caja')->latest()->take(50)->get(), 'caja'],
            ['PRECINTO', PrecintoMovement::with('precinto')->latest()->take(50)->get(), 'precinto'],
        ];
        $movimientos = collect();
        foreach ($movementSets as [$type, $rows, $relation]) {
            foreach ($rows as $movement) {
                $material = $movement->{$relation};
                $movimientos->push((object) [
                    'tipo_material' => $type,
                    'material_nombre' => $material->nombre ?? 'Suministro eliminado',
                    'tipo' => $movement->tipo,
                    'cantidad' => $movement->cantidad,
                    'motivo' => $movement->motivo,
                    'referencia' => $movement->referencia,
                    'saldo_post' => $movement->saldo_post,
                    'created_at' => $movement->created_at,
                ]);
            }
        }
        $movimientos = $movimientos->sortByDesc('created_at')->take(50)->values();

        $receipts = SupplyReceipt::with('supplier', 'user')->latest('id')->take(8)->get();
        $suppliers = SupplySupplier::where('activo', true)->orderBy('razon_social')->get();
        $dispatchItems = SupplyDispatchItem::with('dispatch', 'orderItem')->latest('id')->take(500)->get();

        return view('labels.index', [
            'materials' => $filtered->values(),
            'allMaterials' => $all->values(),
            'movimientos' => $movimientos,
            'receipts' => $receipts,
            'suppliers' => $suppliers,
            'dispatchItems' => $dispatchItems,
            'total' => $total,
            'disponibles' => $disponibles,
            'stockBajo' => $stockBajo,
            'agotadas' => $agotadas,
            'totalStock' => $totalStock,
            'filterTipo' => $filterTipo,
            'filterEstado' => $filterEstado,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('labels.create', [
            'paises' => self::PAISES,
            'zonas'  => self::ZONAS,
            'idiomas'=> self::IDIOMAS,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'       => 'required|string|max:255',
            'idioma'       => 'required|in:ES,PT,EN',
            'stock_minimo' => 'required|numeric|min:0',
            'formato'      => 'nullable|string|max:100',
            'pais'         => 'nullable|string',
            'zona'         => 'nullable|string',
            'stock_inicial'=> 'nullable|numeric|min:0',
        ]);

        $label = Label::create([
            'nombre'       => $request->nombre,
            'idioma'       => $request->idioma,
            'pais'         => $request->idioma === 'ES' ? $request->pais : null,
            'zona'         => $request->idioma === 'PT' ? $request->zona : null,
            'formato'      => $request->formato,
            'stock_actual' => 0,
            'stock_minimo' => $request->stock_minimo,
            'activo'       => true,
        ]);

        // Registra stock inicial como ENTRADA
        $inicial = floatval($request->stock_inicial ?? 0);
        if ($inicial > 0) {
            LabelMovement::create([
                'label_id'  => $label->id,
                'tipo'      => 'ENTRADA',
                'cantidad'  => $inicial,
                'motivo'    => 'Stock inicial',
                'referencia'=> null,
                'saldo_post'=> $inicial,
            ]);
            $label->stock_actual = $inicial;
            $label->save();
        }

        return redirect()->route('labels.index')
                         ->with('success','Etiqueta registrada correctamente.');
    }

    public function edit(Label $label)
    {
        return view('labels.edit', [
            'label'  => $label,
            'paises' => self::PAISES,
            'zonas'  => self::ZONAS,
            'idiomas'=> self::IDIOMAS,
        ]);
    }

    public function update(Request $request, Label $label)
    {
        $request->validate([
            'nombre'       => 'required|string|max:255',
            'idioma'       => 'required|in:ES,PT,EN',
            'stock_minimo' => 'required|numeric|min:0',
            'formato'      => 'nullable|string|max:100',
            'pais'         => 'nullable|string',
            'zona'         => 'nullable|string',
        ]);

        $label->update([
            'nombre'      => $request->nombre,
            'idioma'      => $request->idioma,
            'pais'        => $request->idioma === 'ES' ? $request->pais : null,
            'zona'        => $request->idioma === 'PT' ? $request->zona : null,
            'formato'     => $request->formato,
            'stock_minimo'=> $request->stock_minimo,
        ]);

        return redirect()->route('labels.index')
                         ->with('success','Etiqueta actualizada correctamente.');
    }

    // POST /labels/{label}/movimiento
    public function movimiento(Request $request, Label $label)
    {
        $request->validate([
            'tipo'      => 'required|in:ENTRADA,SALIDA',
            'cantidad'  => 'required|numeric|min:0.01',
            'motivo'    => 'required|string|max:255',
            'referencia'=> 'nullable|string|max:100',
        ]);

        $cantidad = floatval($request->cantidad);

        if ($request->tipo === 'SALIDA' && $cantidad > $label->stock_actual) {
            return back()->withErrors(['cantidad' => 'Stock insuficiente. Disponible: '.$label->stock_actual]);
        }

        $nuevoSaldo = $request->tipo === 'ENTRADA'
            ? $label->stock_actual + $cantidad
            : $label->stock_actual - $cantidad;

        LabelMovement::create([
            'label_id'  => $label->id,
            'tipo'      => $request->tipo,
            'cantidad'  => $cantidad,
            'motivo'    => $request->motivo,
            'referencia'=> $request->referencia,
            'saldo_post'=> $nuevoSaldo,
        ]);

        $label->stock_actual = $nuevoSaldo;
        $label->save();

        return back()->with('success',
            ($request->tipo === 'ENTRADA' ? '+' : '−') .
            $cantidad . ' unidades registradas correctamente.'
        );
    }

    public function show(Label $label)
    {
        $movements = $label->movements()->paginate(20);
        return view('labels.show', compact('label','movements'));
    }

    public function destroy(Label $label)
    {
        $label->update(['activo' => false]);
        return redirect()->route('labels.index')
                         ->with('success','Etiqueta desactivada.');
    }
}