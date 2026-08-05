<?php

namespace App\Repositories\Contracts;

interface CounterRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();
}
