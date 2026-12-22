<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class AlmacenExteriorController extends Controller
{
    /**
     * Plano base: 4 sectores, 5 filas por sector y 4 espacios por fila.
     * Se generan una sola vez; luego el usuario solo asigna mercadería.
     */
    private function asegurarPlanoBase(): void
    {
        if (DB::table('almacen_exterior_ubicaciones')->exists()) {
            return;
        }

        $registros = [];
        foreach (['A', 'B', 'C', 'D'] as $sector) {
            for ($fila = 1; $fila <= 5; $fila++) {
                for ($espacio = 1; $espacio <= 4; $espacio++) {
                    $codigo = $sector . $fila . '-' . str_pad((string) $espacio, 2, '0', STR_PAD_LEFT);
                    $registros[] = [
                        'codigo' => $codigo,
                        'nombre' => 'Ubicación ' . $codigo,
                        'zona' => 'Sector ' . $sector,
                        'tipo' => 'PALETA',
                        'estado' => 'LIBRE',
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        DB::table('almacen_exterior_ubicaciones')->insert($registros);
    }

    public function index(): View
    {
        $this->asegurarPlanoBase();

        $ubicaciones = DB::table('almacen_exterior_ubicaciones')
            ->where('activo', true)
            ->orderBy('zona')->orderBy('codigo')->get()
            ->map(function ($ubicacion) {
                $ubicacion->existencias = DB::table('almacen_exterior_existencias as e')
                    ->where('e.ubicacion_id', $ubicacion->id)
                    ->where('e.cantidad', '>', 0)
                    ->get();

                $ubicacion->total_unidades = $ubicacion->existencias->sum('cantidad');
                $ubicacion->productos_distintos = $ubicacion->existencias->count();

                // La categoría se determina a partir de tipo_item; el detalle mostrará cada línea.
                $ubicacion->categorias = $ubicacion->existencias->map(function ($e) {
                    return $e->tipo_item === 'MATERIA_PRIMA' ? 'MATERIA_PRIMA' : 'PRODUCTO_TERMINADO';
                })->unique()->values();

                if ($ubicacion->existencias->isEmpty()) {
                    $ubicacion->estado_visual = 'LIBRE';
                } elseif ($ubicacion->categorias->count() > 1) {
                    $ubicacion->estado_visual = 'MIXTO';
                } else {
                    $ubicacion->estado_visual = $ubicacion->categorias->first();
                }

                return $ubicacion;
            });

        $resumen = [
            'ubicaciones' => $ubicaciones->count(),
            'ocupadas' => $ubicaciones->filter(fn($u) => $u->productos_distintos > 0)->count(),
            'libres' => $ubicaciones->filter(fn($u) => $u->productos_distintos === 0)->count(),
            'alertas' => $ubicaciones->where('estado', 'ALERTA')->count(),
        ];

        return view('warehouse.exterior.index', compact('ubicaciones', 'resumen'));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:50', 'unique:almacen_exterior_ubicaciones,codigo'],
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

        return redirect()->route('warehouse.exterior.index')->with('success', 'Ubicación creada.');
    }
}
