<?php

namespace App\Repositories\Contracts;

interface CompanyRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery(?int $branchId = null);
}
