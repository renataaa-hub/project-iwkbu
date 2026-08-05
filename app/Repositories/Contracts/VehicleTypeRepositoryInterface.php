<?php

namespace App\Repositories\Contracts;

interface VehicleTypeRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();
}
