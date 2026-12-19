<?php

namespace Tests\Unit;

use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VehiclePaymentStatusTest extends TestCase
{
    public function test_status_follows_expiry_date_not_excel_formula_text(): void
    {
        $formula = '=IF(M2>=TODAY(),"LUNAS","TIDAK LUNAS")';

        $this->assertSame('LUNAS', Vehicle::resolvePaymentStatus(today()->addDay()->toDateString(), $formula));
        $this->assertSame('LUNAS', Vehicle::resolvePaymentStatus(today()->toDateString(), $formula));
        $this->assertSame('TIDAK LUNAS', Vehicle::resolvePaymentStatus(today()->subDay()->toDateString(), $formula));
        $this->assertSame('TIDAK LUNAS', Vehicle::resolvePaymentStatus(null, $formula));
        $this->assertSame('LUNAS', Vehicle::resolvePaymentStatus(null, 'lunas'));
    }

    public function test_is_paid_off_changes_with_time(): void
    {
        $vehicle = new Vehicle(['expiry_date' => today()->toDateString()]);
        $this->assertTrue($vehicle->isPaidOff());

        Carbon::setTestNow(today()->addDay());
        $this->assertFalse($vehicle->isPaidOff());
        $this->assertSame('TIDAK LUNAS', $vehicle->paymentStatusLabel());
        Carbon::setTestNow();
    }
}
