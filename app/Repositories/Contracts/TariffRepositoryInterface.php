<?php

namespace App\Repositories\Contracts;

interface TariffRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();
}
