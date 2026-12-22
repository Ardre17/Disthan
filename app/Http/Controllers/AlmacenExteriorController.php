
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlmacenExteriorController extends Controller
{
    /**
     * Mostrar el plano del Almacén Exterior.
     */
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
            'ocupadas' => $ubicaciones
                ->where('estado', 'OCUPADO')->count(),
            'libres' => $ubicaciones
                ->where('estado', 'LIBRE')->count(),
            'alertas' => $ubicaciones
                ->where('estado', 'ALERTA')->count(),
        ];

        return view('warehouse.exterior.index', compact(
            'ubicaciones',
            'resumen'
        ));
    }
}
