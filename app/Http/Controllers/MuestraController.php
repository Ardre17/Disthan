<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MuestraController extends Controller
{
    public function create()
    {
        $clients = Client::where('activo', true)->orderBy('razon_social')->get();
        $products = Product::where('activo', true)->orderBy('nombre')->get();

        return view('orders.muestras_create', compact('clients', 'products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'fecha_pedido' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'productos.*.cantidad_solicitada' => ['required', 'numeric', 'gt:0'],
        ]);

        $order = DB::transaction(function () use ($data) {
            $nextId = ((int) Order::max('id')) + 1;

            $order = Order::create([
                'numero_orden' => 'ORD-' . str_pad((string) $nextId, 6, '0', STR_PAD_LEFT),
                'client_id' => $data['client_id'] ?? null,
                'tipo_orden' => 'MUESTRA',
                'fecha_pedido' => $data['fecha_pedido'],
                'estado' => 'INCOMPLETO',
                'observaciones' => $data['observaciones'] ?? null,
                'subtotal' => 0,
                'igv' => 0,
                'total' => 0,
            ]);

            foreach ($data['productos'] as $line) {
                OrderDetail::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'cantidad_solicitada' => $line['cantidad_solicitada'],
                    'cantidad_despachada' => 0,
                    'precio_unitario' => 0,
                    'subtotal' => 0,
                    'estado_item' => 'INCOMPLETO',
                ]);
            }

            return $order;
        });

        return redirect()->route('muestras.control', $order)
            ->with('success', 'Muestra creada correctamente.');
    }

    public function control(Order $order)
    {
        abort_unless(strtoupper((string) $order->tipo_orden) === 'MUESTRA', 404);

        $order->load(['client', 'details.product']);
        $clients = Client::where('activo', true)->orderBy('razon_social')->get();
        $products = Product::where('activo', true)->orderBy('nombre')->get();

        return view('orders.muestras_control', compact('order', 'clients', 'products'));
    }

    public function agregarProducto(Request $request, Order $order)
    {
        abort_unless(strtoupper((string) $order->tipo_orden) === 'MUESTRA', 404);

        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'cantidad_solicitada' => ['required', 'numeric', 'gt:0'],
        ]);

        $exists = $order->details()->where('product_id', $data['product_id'])->exists();
        if ($exists) {
            return back()->with('error', 'Ese producto ya está agregado a esta muestra.');
        }

        $order->details()->create([
            'product_id' => $data['product_id'],
            'cantidad_solicitada' => $data['cantidad_solicitada'],
            'cantidad_despachada' => 0,
            'precio_unitario' => 0,
            'subtotal' => 0,
            'estado_item' => 'INCOMPLETO',
        ]);

        return back()->with('success', 'Producto agregado a la muestra.');
    }

    public function actualizarSalida(Request $request, OrderDetail $detail)
    {
        $order = $detail->order;
        abort_unless($order && strtoupper((string) $order->tipo_orden) === 'MUESTRA', 404);

        $data = $request->validate([
            'cantidad_despachada' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($detail, $data, $order) {
            $lockedDetail = OrderDetail::whereKey($detail->id)->lockForUpdate()->firstOrFail();
            $product = Product::whereKey($lockedDetail->product_id)->lockForUpdate()->firstOrFail();

            $requested = (float) $lockedDetail->cantidad_solicitada;
            $newOut = (float) $data['cantidad_despachada'];
            $oldOut = (float) $lockedDetail->cantidad_despachada;
            if ($newOut > $requested) {
                throw ValidationException::withMessages([
                    'cantidad_despachada' => 'La cantidad que sale no puede superar la cantidad solicitada.',
                ]);
            }

            $difference = $newOut - $oldOut;

            // Solo se descuenta o devuelve la diferencia. Guardar dos veces el mismo valor no duplica la salida.
            if ($difference > 0) {
                if ((float) $product->stock < $difference) {
                    throw ValidationException::withMessages([
                        'cantidad_despachada' => 'Stock insuficiente. Disponible: ' . number_format((float) $product->stock, 2),
                    ]);
                }
                $product->stock = (float) $product->stock - $difference;
                $product->save();
            } elseif ($difference < 0) {
                $product->stock = (float) $product->stock + abs($difference);
                $product->save();
            }

            $state = $newOut <= 0 ? 'INCOMPLETO' : ($newOut < $requested ? 'PARCIAL' : 'COMPLETO');
            $lockedDetail->update([
                'cantidad_despachada' => $newOut,
                'estado_item' => $state,
                'precio_unitario' => 0,
                'subtotal' => 0,
            ]);

            $freshOrder = Order::with('details')->whereKey($order->id)->firstOrFail();
            $items = $freshOrder->details;
            if ($items->isNotEmpty() && $items->every(fn ($item) => $item->estado_item === 'COMPLETO')) {
                $freshOrder->estado = 'COMPLETO';
            } elseif ($items->contains(fn ($item) => $item->estado_item === 'PARCIAL' || $item->estado_item === 'COMPLETO')) {
                $freshOrder->estado = 'PARCIAL';
            } else {
                $freshOrder->estado = 'INCOMPLETO';
            }
            $freshOrder->save();
        });

        return redirect()->route('muestras.control', $order)
            ->with('success', 'Salida actualizada y stock ajustado correctamente.');
    }

    public function actualizarDatos(Request $request, Order $order)
    {
        abort_unless(strtoupper((string) $order->tipo_orden) === 'MUESTRA', 404);

        $data = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'observaciones' => ['nullable', 'string', 'max:5000'],
        ]);

        $order->update([
            'client_id' => $data['client_id'] ?? null,
            'observaciones' => $data['observaciones'] ?? null,
        ]);

        return back()->with('success', 'Datos de la muestra actualizados.');
    }
}
