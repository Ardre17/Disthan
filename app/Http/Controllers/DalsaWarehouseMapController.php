<?php

namespace App\Http\Controllers;

use App\Models\DalsaPallet;
use App\Models\DalsaPalletDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DalsaWarehouseMapController extends Controller
{
    private const WIDTH = 10.0;
    private const HEIGHT = 20.0;

    public function index()
    {
        $pallets = $this->palletQuery()->get();
        $inventory = $this->inventoryQuery()->get();

        return view('dalsa.warehouse-map', [
            'palletsData' => $pallets,
            'inventoryData' => $inventory,
            'nextCode' => 'PAL-' . str_pad(((int) DalsaPallet::max('id')) + 1, 3, '0', STR_PAD_LEFT),
        ]);
    }

    public function data()
    {
        return response()->json([
            'pallets' => $this->palletQuery()->get(),
            'inventory' => $this->inventoryQuery()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'codigo' => ['required','string','max:40','unique:dalsa_pallets,codigo'],
            'posicion_x' => ['required','numeric','min:0','max:10'],
            'posicion_y' => ['required','numeric','min:0','max:20'],
            'largo_m' => ['required','numeric','gt:0','max:10'],
            'ancho_m' => ['required','numeric','gt:0','max:20'],
            'rotacion' => ['nullable','in:0,90,180,270'],
            'estado' => ['required','in:LIBRE,OCUPADO,RESERVADO'],
            'observaciones' => ['nullable','string','max:2000'],
        ]);

        $this->assertInside($data);
        $this->assertNoOverlap($data);

        $pallet = DalsaPallet::create($data);
        return response()->json(['message' => 'Pallet creado.', 'pallet' => $this->palletQuery()->findOrFail($pallet->id)], 201);
    }

    public function update(Request $request, DalsaPallet $pallet)
    {
        $data = $request->validate([
            'posicion_x' => ['sometimes','required','numeric','min:0','max:10'],
            'posicion_y' => ['sometimes','required','numeric','min:0','max:20'],
            'largo_m' => ['sometimes','required','numeric','gt:0','max:10'],
            'ancho_m' => ['sometimes','required','numeric','gt:0','max:20'],
            'rotacion' => ['sometimes','required','in:0,90,180,270'],
            'estado' => ['sometimes','required','in:LIBRE,OCUPADO,RESERVADO'],
            'observaciones' => ['nullable','string','max:2000'],
        ]);

        $candidate = array_merge($pallet->only(['posicion_x','posicion_y','largo_m','ancho_m','rotacion']), $data);
        $this->assertInside($candidate);
        $this->assertNoOverlap($candidate, $pallet->id);

        $pallet->update($data);
        return response()->json(['message' => 'Pallet actualizado.', 'pallet' => $this->palletQuery()->findOrFail($pallet->id)]);
    }

    public function destroy(DalsaPallet $pallet)
    {
        if ($pallet->details()->exists()) {
            throw ValidationException::withMessages(['pallet' => 'No se puede eliminar un pallet que tiene mercadería asignada. Retira primero sus asignaciones.']);
        }
        $pallet->delete();
        return response()->json(['message' => 'Pallet eliminado.']);
    }

    public function assign(Request $request, DalsaPallet $pallet)
    {
        $data = $request->validate([
            'dalsa_stock_id' => ['required','integer','exists:dalsa_stock,id'],
            'cantidad_asignada' => ['required','numeric','gt:0'],
        ]);

        $detail = DB::transaction(function () use ($pallet, $data) {
            $stock = DB::table('dalsa_stock')->where('id', $data['dalsa_stock_id'])->lockForUpdate()->first();
            if (!$stock || (float)$stock->cantidad_actual <= 0) {
                throw ValidationException::withMessages(['dalsa_stock_id' => 'El lote no tiene existencia disponible.']);
            }
            $already = (float) DB::table('dalsa_pallet_details')
                ->where('dalsa_stock_id', $stock->id)->sum('cantidad_asignada');
            $requested = (float) $data['cantidad_asignada'];
            if ($already + $requested > (float)$stock->cantidad_actual) {
                throw ValidationException::withMessages(['cantidad_asignada' => 'La cantidad supera el saldo pendiente de ubicación de este lote.']);
            }
            $row = DalsaPalletDetail::where('dalsa_pallet_id', $pallet->id)
                ->where('dalsa_stock_id', $stock->id)->first();
            if ($row) {
                $row->cantidad_asignada = (float)$row->cantidad_asignada + $requested;
                $row->save();
                return $row;
            }
            return DalsaPalletDetail::create([
                'dalsa_pallet_id' => $pallet->id,
                'dalsa_stock_id' => $stock->id,
                'cantidad_asignada' => $requested,
            ]);
        });

        return response()->json(['message' => 'Mercadería ubicada. El inventario y el Kardex no fueron modificados.', 'detail_id' => $detail->id]);
    }

    public function unassign(DalsaPallet $pallet, DalsaPalletDetail $detail)
    {
        abort_unless((int)$detail->dalsa_pallet_id === (int)$pallet->id, 404);
        $detail->delete();
        return response()->json(['message' => 'Asignación retirada. El inventario no fue modificado.']);
    }

    private function palletQuery()
    {
        return DalsaPallet::with(['details.stock.product'])
            ->where('activo', true)->orderBy('codigo');
    }

    private function inventoryQuery()
    {
        return DB::table('dalsa_stock as s')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->leftJoin('dalsa_pallet_details as pd', 'pd.dalsa_stock_id', '=', 's.id')
            ->where('s.cantidad_actual', '>', 0)
            ->where('p.activo', true)
            ->groupBy('s.id','p.sku','p.nombre','s.tipo_mercaderia','s.lote','s.fecha_vencimiento','s.cantidad_actual')
            ->orderBy('p.nombre')->orderBy('s.tipo_mercaderia')->orderBy('s.lote')
            ->selectRaw("s.id as dalsa_stock_id, p.sku, p.nombre, s.tipo_mercaderia, s.lote, s.fecha_vencimiento, s.cantidad_actual, COALESCE(SUM(pd.cantidad_asignada),0) as cantidad_ubicada, GREATEST(s.cantidad_actual-COALESCE(SUM(pd.cantidad_asignada),0),0) as pendiente_ubicacion");
    }

    private function assertInside(array $d): void
    {
        $rotation = (int)($d['rotacion'] ?? 0);
        $width = (float)($d['ancho_m'] ?? 1);
        $length = (float)($d['largo_m'] ?? 1.2);
        $physicalWidth = in_array($rotation, [90,270], true) ? $length : $width;
        $physicalHeight = in_array($rotation, [90,270], true) ? $width : $length;
        if ((float)$d['posicion_x'] + $physicalWidth > self::WIDTH || (float)$d['posicion_y'] + $physicalHeight > self::HEIGHT) {
            throw ValidationException::withMessages(['posicion' => 'La pallet excede los límites del almacén de 10 × 20 metros.']);
        }
    }

    private function assertNoOverlap(array $d, ?int $ignoreId = null): void
    {
        $rotation = (int)($d['rotacion'] ?? 0);
        $w = (float)($d['ancho_m'] ?? 1);
        $h = (float)($d['largo_m'] ?? 1.2);
        if (in_array($rotation, [90,270], true)) [$w,$h] = [$h,$w];

        $others = DalsaPallet::where('activo', true)->when($ignoreId, fn($q) => $q->where('id','<>',$ignoreId))->get();
        foreach ($others as $o) {
            $ow=(float)$o->ancho_m; $oh=(float)$o->largo_m;
            if (in_array((int)$o->rotacion,[90,270],true)) [$ow,$oh]=[$oh,$ow];
            $overlap=(float)$d['posicion_x'] < (float)$o->posicion_x+$ow
                && (float)$d['posicion_x']+$w > (float)$o->posicion_x
                && (float)$d['posicion_y'] < (float)$o->posicion_y+$oh
                && (float)$d['posicion_y']+$h > (float)$o->posicion_y;
            if ($overlap) throw ValidationException::withMessages(['posicion' => "La posición se superpone con la pallet {$o->codigo}."]);
        }
    }
}
