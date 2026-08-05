<?php

namespace App\Repositories\Eloquent;

use App\Models\Tariff;
use App\Repositories\Contracts\TariffRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class TariffRepository extends BaseRepository implements TariffRepositoryInterface
{
    public function __construct(Tariff $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with('vehicleType:id,name')
            ->select('tariffs.*');
    }
}
