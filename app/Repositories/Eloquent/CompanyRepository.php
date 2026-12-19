<?php

namespace App\Repositories\Eloquent;

use App\Models\Company;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class CompanyRepository extends BaseRepository implements CompanyRepositoryInterface
{
    public function __construct(Company $model)
    {
        parent::__construct($model);
    }

    /**
     * @param  int|null  $branchId  hanya perusahaan yang punya kendaraan di cabang ini; jumlah kendaraan dihitung per cabang
     */
    public function getDatatableQuery(?int $branchId = null): Builder
    {
        $inBranch = fn ($query) => $query->where('branch_id', $branchId);

        return $this->model->newQuery()
            ->select('companies.*')
            ->when($branchId, fn ($query) => $query->whereHas('vehicles', $inBranch))
            ->withCount($branchId ? ['vehicles' => $inBranch] : 'vehicles');
    }
}
