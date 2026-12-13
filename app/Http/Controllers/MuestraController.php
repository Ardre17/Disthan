<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Movement;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MuestraController extends Controller
{
    public function index()
    {
        $muestras = Order::with(['client', 'details.product'])
            ->where('tipo_orden', 'MUESTRA')
            ->latest('id')
            ->paginate(20);

        // Order no define una relacion creator en el modelo actual.
        // Recuperamos los nombres por created_by sin eager loading de una relacion inexistente.
        $creatorIds = $muestras->getCollection()
            ->pluck('created_by')
            ->filter()
            ->unique()
            ->values();

        $creators = $creatorIds->isEmpty()
            ? collect()
            : User::whereIn('id', $creatorIds)->pluck('name', 'id');

        $clients = Client::where('activo', true)
            ->orderBy('razon_social')
            ->get();

        $products = Product::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'sku', 'barcode', 'nombre', 'stock']);

        return view('orders.muestras', compact('muestras', 'clients', 'products', 'creators'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'cantidad_solicitada' => ['required', 'numeric', 'gt:0'],
            'cantidad_despachada' => ['required', 'numeric', 'gte:0', 'lte:cantidad_solicitada'],
            'observaciones' => ['nullable', 'string', 'max:3000'],
        ], [
            'cantidad_despachada.lte' => 'La cantidad que sale no puede superar la cantidad solicitada.',
        ]);

        if ((float) $data['cantidad_despachada'] <= 0) {
            throw ValidationException::withMessages([
                'cantidad_despachada' => 'La cantidad que sale debe ser mayor que cero para registrar y descontar stock.',
            ]);
        }

        $order = DB::transaction(function () use ($data) {
            $product = Product::whereKey($data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $cantidadSalida = (float) $data['cantidad_despachada'];
            $stockActual = (float) ($product->stock ?? 0);

            if ($stockActual < $cantidadSalida) {
                throw ValidationException::withMessages([
                    'cantidad_despachada' => 'Stock insuficiente de ' . $product->nombre . '. Disponible: ' . $stockActual,
                ]);
            }

            $nextId = ((int) Order::max('id')) + 1;
            $numero = 'MUE-' . str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);

            $order = Order::create([
                'numero_orden' => $numero,
                'client_id' => $data['client_id'] ?? null,
                'tipo_orden' => 'MUESTRA',
                'fecha_pedido' => now()->toDateString(),
                'estado' => 'COMPLETO',
                'observaciones' => $data['observaciones'] ?? null,
                'subtotal' => 0,
                'igv' => 0,
                'total' => 0,
            ]);

            // created_by existe en orders, pero no esta en el fillable actual del modelo Order.
            $order->created_by = auth()->id();
            $order->save();

            $estadoItem = $cantidadSalida >= (float) $data['cantidad_solicitada']
                ? 'COMPLETO'
                : 'PARCIAL';

            $detail = OrderDetail::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'cantidad_solicitada' => $data['cantidad_solicitada'],
                'cantidad_despachada' => $cantidadSalida,
                'precio_unitario' => 0,
                'subtotal' => 0,
                'estado_item' => $estadoItem,
            ]);

            $product->stock = $stockActual - $cantidadSalida;
            $product->save();

            Movement::create([
                'product_id' => $product->id,
                'tipo' => 'SALIDA',
                'cantidad' => $cantidadSalida,
                'motivo' => 'SALIDA POR MUESTRA ' . $numero,
            ]);

            return $order;
        });

        return redirect()
            ->route('muestras.index')
            ->with('success', 'Muestra ' . $order->numero_orden . ' registrada. El stock fue actualizado.');
    }
}
