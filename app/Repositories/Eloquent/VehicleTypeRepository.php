<?php

namespace App\Repositories\Eloquent;

use App\Models\VehicleType;
use App\Repositories\Contracts\VehicleTypeRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class VehicleTypeRepository extends BaseRepository implements VehicleTypeRepositoryInterface
{
    public function __construct(VehicleType $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->select('vehicle_types.*')
            ->withCount('vehicles');
    }
}
