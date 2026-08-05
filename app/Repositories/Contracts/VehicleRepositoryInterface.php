<?php

namespace App\Repositories\Contracts;

interface VehicleRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();
}
