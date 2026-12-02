<?php

namespace App\Http\Controllers;

use App\Models\SupplySupplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplySupplierController extends Controller
{
    public function index()
    {
        $suppliers = SupplySupplier::orderBy('razon_social')->paginate(25);
        return view('supply-suppliers.index', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        SupplySupplier::create($data);
        return back()->with('success', 'Proveedor registrado.');
    }

    public function update(Request $request, SupplySupplier $supplySupplier)
    {
        $supplySupplier->update($this->validated($request, $supplySupplier));
        return back()->with('success', 'Proveedor actualizado.');
    }

    private function validated(Request $request, ?SupplySupplier $supplier = null): array
    {
        return $request->validate([
            'razon_social' => ['required','string','max:180'],
            'ruc' => ['nullable','digits:11',Rule::unique('supply_suppliers','ruc')->ignore($supplier?->id)],
            'contacto' => ['nullable','string','max:150'],
            'telefono' => ['nullable','string','max:40'],
            'correo' => ['nullable','email','max:180'],
            'direccion' => ['nullable','string','max:250'],
            'observaciones' => ['nullable','string','max:1000'],
            'activo' => ['nullable','boolean'],
        ]);
    }
}
