<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class AlmacenExteriorController extends Controller
{
    /**
     * Muestra el plano del Almacén Exterior.
     */
    public function index(): View
    {
        return view('warehouse.exterior.index');
    }
}
