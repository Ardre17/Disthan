<?php

namespace App\Http\Controllers;

use App\Models\{SupplyReceipt, SupplySupplier, Label, Sticker, Caja, Precinto, SupplyDispatchItem};
use App\Services\SupplyReceiptService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplyReceiptController extends Controller
{
    public function __construct(private SupplyReceiptService $service) {}

    public function index()
    {
        $receipts = SupplyReceipt::with('supplier', 'user')->latest('id')->paginate(20);
        return view('supply-receipts.index', compact('receipts'));
    }

    public function create()
    {
        $suppliers = SupplySupplier::where('activo', true)->orderBy('razon_social')->get();
        $materials = [
            'LABEL' => Label::where('activo', true)->orderBy('nombre')->get(),
            'STICKER' => Sticker::where('activo', true)->orderBy('nombre')->get(),
            'CAJA' => Caja::where('activo', true)->orderBy('nombre')->get(),
            'PRECINTO' => Precinto::where('activo', true)->orderBy('nombre')->get(),
        ];
        $dispatchItems = SupplyDispatchItem::with('dispatch', 'orderItem')
            ->latest('id')->limit(500)->get();
        return view('supply-receipts.create', compact('suppliers', 'materials', 'dispatchItems'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tipo' => ['required', Rule::in(['COMPRA', 'AJUSTE', 'DEVOLUCION'])],
            'fecha' => ['required', 'date'],
            'supplier_id' => ['nullable', 'exists:supply_suppliers,id'],
            'tipo_documento' => ['nullable', 'string', 'max:40'],
            'numero_documento' => ['nullable', 'string', 'max:100'],
            'motivo' => ['nullable', 'string', 'max:500'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tipo_material' => ['required', Rule::in(['LABEL','STICKER','CAJA','PRECINTO'])],
            'items.*.material_id' => ['required', 'integer', 'min:1'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'items.*.tipo_movimiento' => ['nullable', Rule::in(['ENTRADA','SALIDA'])],
            'items.*.costo_unitario' => ['nullable', 'numeric', 'min:0'],
            'items.*.supply_dispatch_item_id' => ['nullable', 'integer', 'exists:supply_dispatch_items,id'],
            'items.*.observacion' => ['nullable', 'string', 'max:500'],
        ]);
        $receipt = $this->service->crear($data, (int) $request->user()->id);
        return redirect()->route('supply-receipts.show', $receipt)->with('success', 'Guía guardada como borrador.');
    }

    public function show(SupplyReceipt $supplyReceipt)
    {
        $supplyReceipt->load('items.dispatchItem.supplyDispatch', 'supplier', 'user', 'confirmedBy');
        return view('supply-receipts.show', ['receipt' => $supplyReceipt]);
    }

    public function confirm(Request $request, SupplyReceipt $supplyReceipt)
    {
        $this->service->confirmar($supplyReceipt, (int) $request->user()->id);
        return back()->with('success', 'Guía confirmada y stock actualizado.');
    }

    public function cancel(SupplyReceipt $supplyReceipt)
    {
        $this->service->cancelar($supplyReceipt);
        return back()->with('success', 'Borrador anulado.');
    }
}
