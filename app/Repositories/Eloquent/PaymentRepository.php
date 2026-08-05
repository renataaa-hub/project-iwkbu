<?php

namespace App\Repositories\Eloquent;

use App\Models\Payment;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class PaymentRepository extends BaseRepository implements PaymentRepositoryInterface
{
    public function __construct(Payment $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with(['billing.company:id,name', 'createdBy:id,name'])
            ->select('payments.*');
    }

    public function generatePaymentNumber(): string
    {
        // Format: PAY/YYYY/MM/DD/XXXX
        
        $dateStr = date('Y/m/d');
        $prefix = "PAY/{$dateStr}/";
        
        $latest = $this->model->newQuery()
            ->where('payment_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();
            
        if ($latest) {
            $parts = explode('/', $latest->payment_number);
            $lastNum = intval(end($parts));
            $newNum = $lastNum + 1;
        } else {
            $newNum = 1;
        }
        
        return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
    }
}
