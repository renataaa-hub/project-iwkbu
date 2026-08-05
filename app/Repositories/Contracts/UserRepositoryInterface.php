<?php

namespace App\Repositories\Contracts;

interface UserRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();
}
