<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProductEntry;

class ProductEntryController extends Controller
{
    /**
     * Solo los productos activos de la categoría Enlatados pueden
     * seleccionarse para entradas directas de inventario.
     */
    private function enlatadosQuery()
    {
        return Product::query()
            ->with('category')
            ->where('activo', true)
            ->whereHas('category', function ($query) {
                $query->where('nombre', 'ILIKE', 'Enlatados')
                      ->where('activo', true);
            });
    }

    public function index(Request $request)
    {
        $query = ProductEntry::with('product', 'user')
            ->orderByDesc('created_at');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $entries = $query->paginate(15)->withQueryString();

        // La misma lista filtrada alimenta el filtro de historial y el modal.
        $products = $this->enlatadosQuery()
            ->orderBy('nombre')
            ->get();

        $totalEntradas = ProductEntry::count();
        $totalUnidades = ProductEntry::sum('quantity');
        $hoy = ProductEntry::whereDate('created_at', today())->sum('quantity');
        $productosActivos = $products->count();

        return view('product_entries.index', compact(
            'entries',
            'products',
            'totalEntradas',
            'totalUnidades',
            'hoy',
            'productosActivos'
        ));
    }

    public function create()
    {
        $products = $this->enlatadosQuery()
            ->orderBy('nombre')
            ->get();

        return view('product_entries.create', compact('products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id'        => 'required|exists:products,id',
            'quantity'          => 'required|numeric|min:0.01',
            'supplier'          => 'nullable|string|max:255',
            'lote'              => 'nullable|string|max:100',
            'fecha_vencimiento' => 'nullable|date',
            'observation'       => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $validated) {
            // Releer y bloquear el producto evita validar una categoría/stock
            // distinta de la que se actualiza en caso de solicitudes simultáneas.
            $product = Product::with('category')
                ->whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $categoryName = trim((string) ($product->category->nombre ?? ''));

            // Validación de servidor: no se confía en las opciones del navegador.
            if (
                !$product->activo ||
                mb_strtolower($categoryName, 'UTF-8') !== 'enlatados'
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'product_id' => 'Solo se permiten entradas directas de productos activos de la categoría Enlatados.',
                ]);
            }

            $stockAntes = (float) $product->stock;
            $cantidad = (float) $validated['quantity'];
            $stockDespues = $stockAntes + $cantidad;

            ProductEntry::create([
                'product_id'        => $product->id,
                'quantity'          => $cantidad,
                'stock_before'      => $stockAntes,
                'stock_after'       => $stockDespues,
                'supplier'          => $validated['supplier'] ?? null,
                'lote'              => $validated['lote'] ?? null,
                'fecha_vencimiento' => $validated['fecha_vencimiento'] ?? null,
                'observation'       => $validated['observation'] ?? null,
                'user_id'           => auth()->id(),
            ]);

            $product->stock = $stockDespues;

            if ($request->filled('lote')) {
                $product->lote = $validated['lote'];
            }

            if ($request->filled('fecha_vencimiento')) {
                $product->fecha_vencimiento = $validated['fecha_vencimiento'];
            }

            $product->save();
        });

        $productName = Product::findOrFail($validated['product_id'])->nombre;

        return redirect()->route('product-entries.index')
            ->with('success', "Entrada registrada. +{$validated['quantity']} unidades de {$productName}.");
    }
}
