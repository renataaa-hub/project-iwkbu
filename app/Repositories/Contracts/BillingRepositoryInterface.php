<?php

namespace App\Repositories\Contracts;

interface BillingRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();

    /**
     * Generate unique billing number
     */
    public function generateBillingNumber(int $year, int $month): string;
}
