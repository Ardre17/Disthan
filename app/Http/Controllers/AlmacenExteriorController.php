
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class AlmacenExteriorController extends Controller
{
    public function index(): View
    {
        $ubicaciones = DB::table('almacen_exterior_ubicaciones')
            ->where('activo', true)
            ->orderBy('zona')
            ->orderBy('codigo')
            ->get()
            ->map(function ($ubicacion) {
                $ubicacion->existencias = DB::table(
                    'almacen_exterior_existencias'
                )
                    ->where('ubicacion_id', $ubicacion->id)
                    ->where('cantidad', '>', 0)
                    ->get();

                $ubicacion->total_unidades =
                    $ubicacion->existencias->sum('cantidad');

                $ubicacion->productos_distintos =
                    $ubicacion->existencias->count();

                return $ubicacion;
            });

        $resumen = [
            'ubicaciones' => $ubicaciones->count(),
            'ocupadas' => $ubicaciones->where('estado', 'OCUPADO')->count(),
            'libres' => $ubicaciones->where('estado', 'LIBRE')->count(),
            'alertas' => $ubicaciones->where('estado', 'ALERTA')->count(),
        ];

        return view('warehouse.exterior.index', compact(
            'ubicaciones',
            'resumen'
        ));
    }

    /**
     * Registrar una ubicación física.
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                'unique:almacen_exterior_ubicaciones,codigo',
            ],
            'nombre' => ['required', 'string', 'max:150'],
            'zona' => ['nullable', 'string', 'max:100'],
            'tipo' => ['required', 'in:ESPACIO,PALETA,AREA,PICKING'],
            'observaciones' => ['nullable', 'string'],
        ]);

        DB::table('almacen_exterior_ubicaciones')->insert([
            'codigo' => strtoupper(trim($datos['codigo'])),
            'nombre' => trim($datos['nombre']),
            'zona' => $datos['zona'] ?? null,
            'tipo' => $datos['tipo'],
            'estado' => 'LIBRE',
            'observaciones' => $datos['observaciones'] ?? null,
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('warehouse.exterior.index')
            ->with('success', 'Ubicación creada correctamente.');
    }
}
