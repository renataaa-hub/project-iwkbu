<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\Payment;
use App\Models\Invoice;
use App\Enums\BillingStatus;
use Illuminate\Support\Facades\DB;

class MergeBillingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */ 
    protected $signature = 'iwkbu:merge-billings';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Merge multiple unpaid/partial billings into a single master billing per company';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        DB::beginTransaction();
        try {
            $companyIds = Billing::whereIn('status', [BillingStatus::UNPAID, BillingStatus::PARTIAL])
                ->groupBy('company_id')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('company_id');

            $mergedCount = 0;

            foreach ($companyIds as $companyId) {
                $billings = Billing::where('company_id', $companyId)
                    ->whereIn('status', [BillingStatus::UNPAID, BillingStatus::PARTIAL])
                    ->orderBy('id', 'asc')
                    ->get();
                    
                if ($billings->count() <= 1) continue;

                $master = $billings->first();
                $others = $billings->slice(1);

                foreach ($others as $other) {
                    BillingItem::where('billing_id', $other->id)->update(['billing_id' => $master->id]);
                    Payment::where('billing_id', $other->id)->update(['billing_id' => $master->id]);
                    Invoice::where('billing_id', $other->id)->update(['billing_id' => $master->id]);
                    
                    $master->total_amount += $other->total_amount;
                    $master->paid_amount += $other->paid_amount;
                    $master->outstanding_amount += $other->outstanding_amount;
                    
                    $other->forceDelete();
                    $mergedCount++;
                }
                
                if ($master->paid_amount > 0 && $master->outstanding_amount > 0) {
                    $master->status = BillingStatus::PARTIAL;
                } elseif ($master->outstanding_amount == 0 && $master->total_amount > 0) {
                    $master->status = BillingStatus::PAID;
                }
                
                $master->save();
                $this->info("Merged billings for company $companyId into master billing ID {$master->id}");
            }
            
            DB::commit();
            $this->info("Done. Merged $mergedCount old billings.");
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Error: " . $e->getMessage());
        }
    }
}
