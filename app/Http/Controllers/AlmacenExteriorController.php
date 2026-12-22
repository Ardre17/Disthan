<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class AlmacenExteriorController extends Controller
{
    /**
     * Plano físico inspirado en el mapa principal:
     * dos niveles; sectores A y B con racks; A5 con dos espacios;
     * B1 mesa de empaque, B2 oficina; Sector C y Picking de libre disposición.
     */
    private function asegurarPlanoBase(): void
    {
        $base = [];

        foreach ([1, 2] as $nivel) {
            foreach (['A', 'B'] as $fila) {
                $espacios = $fila === 'A' ? [1, 2, 3, 4, 5] : [3, 4, 5];

                foreach ($espacios as $espacio) {
                    $slots = ($fila === 'A' && $espacio === 5) ? [1, 2] : [1, 2, 3, 4];

                    foreach ($slots as $slot) {
                        $codigo = "N{$nivel}-{$fila}{$espacio}-" . str_pad((string) $slot, 2, '0', STR_PAD_LEFT);
                        $base[] = [
                            'codigo' => $codigo,
                            'nombre' => "Nivel {$nivel} · Rack {$fila}{$espacio} · Espacio {$slot}",
                            'zona' => "Nivel {$nivel} · Sector {$fila}",
                            'nivel' => $nivel,
                            'tipo' => 'PALETA',
                            'fila' => $fila,
                            'espacio' => $espacio,
                            'slot' => $slot,
                            'estado' => 'LIBRE',
                            'activo' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }

            // Sector C es una zona amplia de libre disposición, no se divide en paletas.
            $base[] = [
                'codigo' => "N{$nivel}-SECTOR-C",
                'nombre' => "Sector C · Disposición libre · Nivel {$nivel}",
                'zona' => "Nivel {$nivel} · Sector C",
                'nivel' => $nivel,
                'tipo' => 'AREA',
                'fila' => 'C',
                'espacio' => 1,
                'slot' => 1,
                'estado' => 'LIBRE',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Zonas generales sin divisiones de paletas.
        $base[] = [
            'codigo' => 'PICKING',
            'nombre' => 'Zona de picking · Disposición libre',
            'zona' => 'Zona de picking',
            'nivel' => 1,
            'tipo' => 'PICKING',
            'fila' => 'P',
            'espacio' => 1,
            'slot' => 1,
            'estado' => 'LIBRE',
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        foreach ($base as $item) {
            DB::table('almacen_exterior_ubicaciones')->updateOrInsert(
                ['codigo' => $item['codigo']],
                $item
            );
        }
    }

    public function index(): View
    {
        $this->asegurarPlanoBase();

        $ubicaciones = DB::table('almacen_exterior_ubicaciones')
            ->where('activo', true)
            ->orderBy('nivel')->orderBy('fila')->orderBy('espacio')->orderBy('slot')
            ->get()
            ->map(function ($ubicacion) {
                $ubicacion->existencias = DB::table('almacen_exterior_existencias')
                    ->where('ubicacion_id', $ubicacion->id)
                    ->where('cantidad', '>', 0)
                    ->get();

                $ubicacion->total_unidades = $ubicacion->existencias->sum('cantidad');
                $ubicacion->productos_distintos = $ubicacion->existencias->count();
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
            'ubicaciones' => $ubicaciones->where('tipo', 'PALETA')->count(),
            'ocupadas' => $ubicaciones->where('tipo', 'PALETA')->filter(fn ($u) => $u->productos_distintos > 0)->count(),
            'libres' => $ubicaciones->where('tipo', 'PALETA')->filter(fn ($u) => $u->productos_distintos === 0)->count(),
            'alertas' => $ubicaciones->where('estado', 'ALERTA')->count(),
        ];

        return view('warehouse.exterior.index', compact('ubicaciones', 'resumen'));
    }

    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('warehouse.exterior.index')
            ->with('error', 'El plano físico ya está precargado. Selecciona un espacio del mapa.');
    }
}
