<?php

namespace App\Repositories\Eloquent;

use App\Models\Vehicle;
use App\Repositories\Contracts\VehicleRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class VehicleRepository extends BaseRepository implements VehicleRepositoryInterface
{
    public function __construct(Vehicle $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with([
                'company:id,name',
                'vehicleType:id,name',
                'tariff:id,name,amount',
                'counter:id,name,branch_id',
                'counter.branch:id,name'
            ])
            ->select('vehicles.*');
    }
}
