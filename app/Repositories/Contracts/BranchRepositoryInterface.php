<?php

namespace App\Repositories\Contracts;

interface BranchRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();
}
