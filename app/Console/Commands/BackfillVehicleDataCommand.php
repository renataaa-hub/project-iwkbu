<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DocumentUploadRow;
use Illuminate\Support\Facades\DB;
use App\Models\Vehicle;

class BackfillVehicleDataCommand extends Command
{
    protected $signature = 'backfill:vehicles';
    protected $description = 'Backfill arrears and payment status to vehicles';

    public function handle()
    {
        $this->info('Starting backfill...');
        
        $total = DocumentUploadRow::count();
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        DocumentUploadRow::chunk(500, function ($rows) use ($bar) {
            DB::beginTransaction();
            try {
                foreach ($rows as $row) {
                    if (!empty($row->nomor_polisi)) {
                        Vehicle::where('plate_number', $row->nomor_polisi)->update([
                            'arrears_months' => Vehicle::monthsOverdue($row->akhir_berlaku),
                            'payment_status' => Vehicle::resolvePaymentStatus($row->akhir_berlaku, $row->status_lunas_iwkbu),
                        ]);
                    }
                    $bar->advance();
                }
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error('Failed: ' . $e->getMessage());
                return false;
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info('Backfill completed!');
    }
}
