<?php

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Repositories\Contracts\BranchRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BranchRepository extends BaseRepository implements BranchRepositoryInterface
{
    public function __construct(Branch $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->select('branches.*')
            ->withCount([
                'vehicles',
                'vehicles as companies_count' => fn ($query) => $query->select(DB::raw('count(distinct company_id)')),
            ]);
    }
}
