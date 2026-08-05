<?php

namespace App\Repositories\Contracts;

interface PaymentRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Get datatable query builder
     */
    public function getDatatableQuery();

    /**
     * Generate unique payment number
     */
    public function generatePaymentNumber(): string;
}
