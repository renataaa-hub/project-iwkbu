<?php

namespace App\Repositories\Eloquent;

use App\Models\Billing;
use App\Repositories\Contracts\BillingRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

class BillingRepository extends BaseRepository implements BillingRepositoryInterface
{
    public function __construct(Billing $model)
    {
        parent::__construct($model);
    }

    public function getDatatableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with(['company:id,name', 'generatedBy:id,name', 'collectionVisit:id,billing_id,status'])
            ->select('billings.*')
            ->withCount('items');
    }

    public function generateBillingNumber(int $year, int $month): string
    {
        // Format: INV/YYYY/MM/XXXX
        // where XXXX is sequential number reset every month
        
        $monthStr = str_pad($month, 2, '0', STR_PAD_LEFT);
        $prefix = "INV/{$year}/{$monthStr}/";
        
        $latest = $this->model->newQuery()
            ->where('billing_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();
            
        if ($latest) {
            $parts = explode('/', $latest->billing_number);
            $lastNum = intval(end($parts));
            $newNum = $lastNum + 1;
        } else {
            $newNum = 1;
        }
        
        return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
    }
}
