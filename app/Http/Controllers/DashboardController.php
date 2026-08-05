<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Dashboard Controller.
 *
 * Controller tipis — hanya mengembalikan view.
 * Data dashboard akan diisi oleh DashboardService di Fase 5.
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.index');
    }
}
