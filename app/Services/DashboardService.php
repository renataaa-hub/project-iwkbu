<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Vehicle;
use App\Models\Billing;
use App\Enums\BillingStatus;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getDashboardData(?string $startDate = null, ?string $endDate = null, ?string $trendYear = null): array
    {
        $currentYear = $trendYear ?? date('Y');
        $currentMonth = date('m');

        $availableYears = Billing::select('billing_year')
            ->distinct()
            ->orderBy('billing_year', 'desc')
            ->pluck('billing_year')
            ->toArray();
            
        if (empty($availableYears)) {
            $availableYears = [date('Y')];
        }

        // Total Perusahaan Aktif (atau semua)
        $totalCompanies = Company::count();

        // Total Kendaraan Aktif
        $totalVehicles = Vehicle::count();

        // Tagihan Keseluruhan (All Time)
        $totalBilledAllTime = Billing::sum('total_amount');

        // Collection Rate: Total Terbayar / Total Tagihan Seluruh Waktu
        $allTimeBilled = Billing::sum('total_amount');
        $allTimePaid = Billing::sum('paid_amount');
        $collectionRate = $allTimeBilled > 0 ? round(($allTimePaid / $allTimeBilled) * 100, 1) : 0;

        // Ringkasan Keseluruhan
        $sudahBayarAllTime = Billing::sum('paid_amount');
        
        $belumBayarAllTime = Billing::sum('outstanding_amount');

        // --- FILTERED DATA (BY DATE) ---
        $filteredQuery = Billing::query();
        if ($startDate) {
            $filteredQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $filteredQuery->whereDate('created_at', '<=', $endDate);
        }

        $filteredTotalBilled = $filteredQuery->sum('total_amount');
        $filteredTotalPaid = $filteredQuery->sum('paid_amount');
        $filteredTotalOutstanding = $filteredQuery->sum('outstanding_amount');

        $filteredPaidPercentage = $filteredTotalBilled > 0 ? round(($filteredTotalPaid / $filteredTotalBilled) * 100, 1) : 0;
        $filteredOutstandingPercentage = $filteredTotalBilled > 0 ? round(($filteredTotalOutstanding / $filteredTotalBilled) * 100, 1) : 0;

        // Trend 12 Bulan (Berdasarkan billing_month)
        $trendData = $this->getTrendData($currentYear);

        // Outstanding per Perusahaan (Top 5)
        $topOutstanding = Company::withSum('billings as total_outstanding', 'outstanding_amount')
            ->orderByDesc('total_outstanding')
            ->limit(5)
            ->get()
            ->filter(function ($company) {
                return $company->total_outstanding > 0;
            });

        $topOutstandingLabels = [];
        $topOutstandingSeries = [];
        foreach ($topOutstanding as $company) {
            $topOutstandingLabels[] = $company->name;
            $topOutstandingSeries[] = (float) $company->total_outstanding;
        }

        if (empty($topOutstandingSeries)) {
            $topOutstandingLabels = ['Tidak ada data'];
            $topOutstandingSeries = [0];
        }

        return [
            'totalCompanies' => $totalCompanies,
            'totalVehicles' => $totalVehicles,
            'totalBilledAllTime' => $totalBilledAllTime,
            'collectionRate' => $collectionRate,
            'sudahBayarAllTime' => $sudahBayarAllTime,
            'belumBayarAllTime' => $belumBayarAllTime,
            'trendTagihan' => $trendData['tagihan'],
            'trendTerbayar' => $trendData['terbayar'],
            'topOutstandingLabels' => $topOutstandingLabels,
            'topOutstandingSeries' => $topOutstandingSeries,
            'currentYear' => $currentYear,
            'availableYears' => $availableYears,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'filteredTotalBilled' => $filteredTotalBilled,
            'filteredTotalPaid' => $filteredTotalPaid,
            'filteredTotalOutstanding' => $filteredTotalOutstanding,
            'filteredPaidPercentage' => $filteredPaidPercentage,
            'filteredOutstandingPercentage' => $filteredOutstandingPercentage,
        ];
    }

    protected function getTrendData($year): array
    {
        $tagihan = array_fill(0, 12, 0);
        $terbayar = array_fill(0, 12, 0);

        // Group by billing_month
        $billings = Billing::where('billing_year', $year)
            ->select('billing_month', DB::raw('SUM(total_amount) as total'), DB::raw('SUM(paid_amount) as paid'))
            ->groupBy('billing_month')
            ->get();

        foreach ($billings as $billing) {
            $index = $billing->billing_month - 1;
            if ($index >= 0 && $index < 12) {
                $tagihan[$index] = (float) $billing->total;
                $terbayar[$index] = (float) $billing->paid;
            }
        }

        return [
            'tagihan' => $tagihan,
            'terbayar' => $terbayar,
        ];
    }
}
