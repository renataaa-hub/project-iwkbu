<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Services\Dashboard\ArrearsInsightService;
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
        protected \App\Services\DashboardService $dashboardService,
        protected ArrearsInsightService $insights
    ) {}

    public function index(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $trendYear = $request->input('trend_year');

        $data = $this->dashboardService->getDashboardData($startDate, $endDate, $trendYear);

        $data['insight'] = [
            'overview' => $this->insights->overview(),
            'branches' => $this->insights->topBranches(10),
            'companies' => $this->insights->topCompanies(null, 10),
            'aging' => $this->insights->aging(),
            'statuses' => $this->insights->byVehicleStatus(),
            'types' => $this->insights->byVehicleType(),
            'pipeline' => $this->insights->visitPipeline(),
            'remarks' => $this->insights->visitRemarks(),
        ];

        return view('dashboard.index', $data);
    }

    /**
     * Drill-down insight: perusahaan apa yang menyebabkan tunggakan di satu cabang, dan mengapa.
     */
    public function branch(Branch $branch)
    {
        return view('dashboard.branch', [
            'branch' => $branch,
            'overview' => $this->insights->overview($branch->id),
            'companies' => $this->insights->topCompanies($branch->id, 25),
            'aging' => $this->insights->aging($branch->id),
            'statuses' => $this->insights->byVehicleStatus($branch->id),
            'types' => $this->insights->byVehicleType($branch->id),
            'remarks' => $this->insights->visitRemarks($branch->id),
        ]);
    }

    /**
     * Drill-down insight satu perusahaan (opsional dibatasi satu cabang): kendaraan mana yang menunggak.
     */
    public function company(Request $request, Company $company)
    {
        $branch = $request->filled('branch_id') ? Branch::find($request->integer('branch_id')) : null;

        return view('dashboard.company', [
            'company' => $company,
            'branch' => $branch,
            'overview' => $this->insights->overview($branch?->id, $company->id),
            'aging' => $this->insights->aging($branch?->id, $company->id),
            'statuses' => $this->insights->byVehicleStatus($branch?->id, $company->id),
            'vehicles' => $this->insights->overdueVehicles($company->id, $branch?->id),
            'remarks' => $this->insights->visitRemarks($branch?->id, $company->id),
            'visits' => $company->collectionVisits()->latest('printed_at')->limit(5)->get(),
        ]);
    }
}
