<?php

namespace App\Repositories\Contracts;

interface RoleRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();
}
