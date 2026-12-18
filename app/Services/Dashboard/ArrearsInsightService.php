<?php

namespace App\Services\Dashboard;

use App\Enums\CollectionVisitStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Insight tunggakan IWKBU untuk dashboard.
 *
 * Tunggakan dihitung langsung dari data kendaraan: kendaraan menunggak bila akhir masa berlaku
 * sudah lewat (sama dengan rumus "Status Lunas" di file Excel). Lama tunggakan = jumlah bulan sejak
 * akhir berlaku (bulan berjalan dihitung), estimasi nilai = lama tunggakan × tarif per bulan.
 */
class ArrearsInsightService
{
    /** Status kendaraan dari Excel yang menandakan armada tidak beroperasi normal. */
    public const NON_OPERATING_STATUSES = ['RUSAK SEMENTARA', 'RUSAK SELAMANYA', 'CADANGAN', 'MUTASI KELUAR', 'UBAH BENTUK', 'GANTI NOPOL BARU'];

    public const AGING_BUCKETS = [
        '1–3 bln' => [1, 3],
        '4–6 bln' => [4, 6],
        '7–12 bln' => [7, 12],
        '13–24 bln' => [13, 24],
        '> 24 bln' => [25, null],
    ];

    /**
     * Satu baris per kendaraan aktif beserta lama & estimasi tunggakannya.
     */
    public function vehicles(): Builder
    {
        $months = "CASE WHEN v.expiry_date < CURRENT_DATE
            THEN (EXTRACT(YEAR FROM AGE(CURRENT_DATE, v.expiry_date)) * 12 + EXTRACT(MONTH FROM AGE(CURRENT_DATE, v.expiry_date)) + 1)::int
            ELSE 0 END";

        return DB::table('vehicles as v')
            ->leftJoin('tariffs as t', 't.id', '=', 'v.tariff_id')
            ->whereNull('v.deleted_at')
            ->where('v.is_active', true)
            ->select([
                'v.id', 'v.plate_number', 'v.company_id', 'v.branch_id', 'v.vehicle_type_id',
                'v.vehicle_status', 'v.expiry_date',
                DB::raw('COALESCE(t.amount, 0) as tariff'),
                DB::raw("{$months} as months_overdue"),
                DB::raw("({$months}) * COALESCE(t.amount, 0) as arrears_amount"),
            ]);
    }

    private function base(?int $branchId = null, ?int $companyId = null): Builder
    {
        return DB::query()->fromSub($this->vehicles(), 'x')
            ->when($branchId, fn ($q) => $q->where('x.branch_id', $branchId))
            ->when($companyId, fn ($q) => $q->where('x.company_id', $companyId));
    }

    private function nonOperatingSql(): string
    {
        $list = collect(self::NON_OPERATING_STATUSES)->map(fn ($s) => DB::getPdo()->quote($s))->implode(',');

        return "x.vehicle_status IN ({$list})";
    }

    public function overview(?int $branchId = null, ?int $companyId = null): array
    {
        $row = $this->base($branchId, $companyId)->selectRaw("
            COUNT(*) as fleet,
            COUNT(*) FILTER (WHERE x.months_overdue > 0) as overdue,
            COALESCE(SUM(x.arrears_amount), 0) as amount,
            COALESCE(AVG(x.months_overdue) FILTER (WHERE x.months_overdue > 0), 0) as avg_months,
            COALESCE(MAX(x.months_overdue), 0) as max_months,
            COUNT(DISTINCT x.company_id) FILTER (WHERE x.months_overdue > 0) as companies,
            COUNT(*) FILTER (WHERE x.expiry_date BETWEEN CURRENT_DATE AND CURRENT_DATE + 30) as due_soon,
            COUNT(*) FILTER (WHERE x.months_overdue > 0 AND {$this->nonOperatingSql()}) as overdue_non_operating
        ")->first();

        return [
            'fleet' => (int) $row->fleet,
            'overdue' => (int) $row->overdue,
            'overdue_pct' => $row->fleet ? round($row->overdue / $row->fleet * 100, 1) : 0,
            'amount' => (float) $row->amount,
            'avg_months' => round((float) $row->avg_months, 1),
            'max_months' => (int) $row->max_months,
            'companies' => (int) $row->companies,
            'due_soon' => (int) $row->due_soon,
            'overdue_non_operating' => (int) $row->overdue_non_operating,
        ];
    }

    /**
     * Cabang dengan estimasi tunggakan terbesar.
     */
    public function topBranches(int $limit = 10): Collection
    {
        return $this->base()
            ->leftJoin('branches as b', 'b.id', '=', 'x.branch_id')
            ->groupBy('x.branch_id', 'b.name')
            ->selectRaw("
                x.branch_id, COALESCE(b.name, 'Tanpa Cabang') as name,
                COUNT(*) as fleet,
                COUNT(*) FILTER (WHERE x.months_overdue > 0) as overdue,
                COUNT(DISTINCT x.company_id) FILTER (WHERE x.months_overdue > 0) as companies,
                SUM(x.arrears_amount) as amount,
                COALESCE(AVG(x.months_overdue) FILTER (WHERE x.months_overdue > 0), 0) as avg_months
            ")
            ->havingRaw('SUM(x.arrears_amount) > 0')
            ->orderByDesc('amount')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => $this->withPct($r));
    }

    /**
     * Perusahaan dengan estimasi tunggakan terbesar, lengkap dengan alasan yang terbaca dari data.
     */
    public function topCompanies(?int $branchId = null, int $limit = 10): Collection
    {
        $scopeTotal = max(1, $this->overview($branchId)['amount']);

        return $this->base($branchId)
            ->join('companies as c', 'c.id', '=', 'x.company_id')
            ->groupBy('x.company_id', 'c.name', 'c.code')
            ->selectRaw("
                x.company_id, c.name, c.code,
                COUNT(*) as fleet,
                COUNT(*) FILTER (WHERE x.months_overdue > 0) as overdue,
                SUM(x.arrears_amount) as amount,
                COALESCE(AVG(x.months_overdue) FILTER (WHERE x.months_overdue > 0), 0) as avg_months,
                MAX(x.months_overdue) as max_months,
                MAX(x.expiry_date) as latest_expiry,
                COUNT(*) FILTER (WHERE x.months_overdue > 0 AND {$this->nonOperatingSql()}) as overdue_non_operating
            ")
            ->havingRaw('SUM(x.arrears_amount) > 0')
            ->orderByDesc('amount')
            ->limit($limit)
            ->get()
            ->map(function ($r) use ($scopeTotal) {
                $r = $this->withPct($r);
                $r->share_pct = round($r->amount / $scopeTotal * 100, 1);
                $r->reasons = $this->reasons($r);

                return $r;
            });
    }

    public function aging(?int $branchId = null, ?int $companyId = null): array
    {
        $select = collect(self::AGING_BUCKETS)->map(function ($range, $label) {
            [$from, $to] = $range;
            $cond = 'x.months_overdue >= ' . $from . ($to ? ' AND x.months_overdue <= ' . $to : '');

            return 'COUNT(*) FILTER (WHERE ' . $cond . ') as "' . $label . '"';
        })->implode(', ');

        $row = (array) $this->base($branchId, $companyId)->selectRaw($select)->first();

        return ['labels' => array_keys($row), 'series' => array_map('intval', array_values($row))];
    }

    /**
     * Tunggakan per status kendaraan dari Excel (beroperasi, rusak, cadangan, ...): penjelas "mengapa".
     */
    public function byVehicleStatus(?int $branchId = null, ?int $companyId = null): Collection
    {
        return $this->base($branchId, $companyId)
            ->where('x.months_overdue', '>', 0)
            ->groupBy('x.vehicle_status')
            ->selectRaw("COALESCE(x.vehicle_status, 'TIDAK DIKETAHUI') as status, COUNT(*) as overdue, SUM(x.arrears_amount) as amount")
            ->orderByDesc('overdue')
            ->get();
    }

    public function byVehicleType(?int $branchId = null, ?int $companyId = null, int $limit = 8): Collection
    {
        return $this->base($branchId, $companyId)
            ->leftJoin('vehicle_types as vt', 'vt.id', '=', 'x.vehicle_type_id')
            ->where('x.months_overdue', '>', 0)
            ->groupBy('vt.name')
            ->selectRaw("COALESCE(vt.name, 'Tidak diketahui') as name, COUNT(*) as overdue, SUM(x.arrears_amount) as amount")
            ->orderByDesc('amount')
            ->limit($limit)
            ->get();
    }

    /**
     * Kendaraan menunggak suatu perusahaan, terlama di atas.
     */
    public function overdueVehicles(int $companyId, ?int $branchId = null): Collection
    {
        return $this->base($branchId, $companyId)
            ->leftJoin('vehicle_types as vt', 'vt.id', '=', 'x.vehicle_type_id')
            ->leftJoin('branches as b', 'b.id', '=', 'x.branch_id')
            ->where('x.months_overdue', '>', 0)
            ->select('x.*', 'vt.name as vehicle_type', 'b.name as branch')
            ->orderByDesc('x.months_overdue')
            ->orderBy('x.plate_number')
            ->get();
    }

    /**
     * Hasil kunjungan lapangan: keterangan petugas per kendaraan (sudah bayar, rusak, dijual, ...).
     */
    public function visitRemarks(?int $branchId = null, ?int $companyId = null): Collection
    {
        return DB::table('collection_visit_vehicles as cvv')
            ->join('collection_visits as cv', 'cv.id', '=', 'cvv.collection_visit_id')
            ->join('vehicles as v', 'v.id', '=', 'cvv.vehicle_id')
            ->whereNull('cv.deleted_at')
            ->whereNotNull('cvv.remark')
            ->when($branchId, fn ($q) => $q->where('v.branch_id', $branchId))
            ->when($companyId, fn ($q) => $q->where('cv.company_id', $companyId))
            ->groupBy('cvv.remark')
            ->selectRaw('cvv.remark, COUNT(*) as total')
            ->orderByDesc('total')
            ->get();
    }

    public function visitPipeline(): array
    {
        $counts = DB::table('collection_visits')->whereNull('deleted_at')
            ->groupBy('status')->selectRaw('status, COUNT(*) as total')->pluck('total', 'status');

        return [
            'ongoing' => (int) ($counts[CollectionVisitStatus::ONGOING->value] ?? 0),
            'completed' => (int) ($counts[CollectionVisitStatus::COMPLETED->value] ?? 0),
        ];
    }

    private function withPct(object $r): object
    {
        $r->overdue_pct = $r->fleet ? round($r->overdue / $r->fleet * 100, 1) : 0;
        $r->avg_months = round((float) $r->avg_months, 1);
        $r->amount = (float) $r->amount;

        return $r;
    }

    /**
     * Alasan tunggakan yang dapat dibaca langsung dari data perusahaan.
     *
     * @return array<int, string>
     */
    private function reasons(object $r): array
    {
        $reasons = [];

        if ($r->overdue_pct >= 80) {
            $reasons[] = "Hampir seluruh armada menunggak ({$r->overdue_pct}% dari {$r->fleet} kendaraan)";
        } elseif ($r->overdue_pct >= 50) {
            $reasons[] = "Lebih dari separuh armada menunggak ({$r->overdue_pct}%)";
        }

        if ($r->avg_months >= 12) {
            $reasons[] = "Tunggakan sudah lama: rata-rata {$r->avg_months} bulan, terlama {$r->max_months} bulan";
        }

        if ($r->overdue_non_operating > 0) {
            $reasons[] = "{$r->overdue_non_operating} kendaraan menunggak berstatus rusak/cadangan/mutasi — kemungkinan tidak beroperasi";
        }

        if ($r->latest_expiry && $r->overdue === (int) $r->fleet) {
            $reasons[] = 'Seluruh armada sudah lewat masa berlaku; masa berlaku terakhir habis ' . \Carbon\Carbon::parse($r->latest_expiry)->locale('id')->translatedFormat('d F Y');
        }

        if ($r->share_pct >= 20) {
            $reasons[] = "Penyumbang besar: {$r->share_pct}% dari total tunggakan";
        }

        return $reasons ?: ['Tunggakan tersebar pada sebagian armada'];
    }
}
