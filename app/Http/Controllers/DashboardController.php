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
    public function __construct(
        protected \App\Services\DashboardService $dashboardService
    ) {}

    public function index(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $trendYear = $request->input('trend_year');

        $data = $this->dashboardService->getDashboardData($startDate, $endDate, $trendYear);
        return view('dashboard.index', $data);
    }
}
