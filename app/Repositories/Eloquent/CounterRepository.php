<?php

namespace App\Repositories\Eloquent;

use App\Models\Counter;
use App\Repositories\Contracts\CounterRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class CounterRepository extends BaseRepository implements CounterRepositoryInterface
{
    public function __construct(Counter $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with('branch:id,name') // Eager load branch
            ->select('counters.*')
            ->withCount('vehicles');
    }
}
