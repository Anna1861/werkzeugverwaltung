<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\Device;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoanConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_active_loan_for_same_device_is_rejected(): void
    {
        $device = Device::factory()->create();
        Loan::factory()->for($device)->create(['status' => LoanStatus::Ausgegeben]);

        $this->expectException(QueryException::class);

        Loan::factory()->for($device)->create(['status' => LoanStatus::Angefragt]);
    }

    public function test_new_loan_is_possible_after_return(): void
    {
        $device = Device::factory()->create();
        $user = User::factory()->create();

        $loan = Loan::factory()->for($device)->for($user)->create(['status' => LoanStatus::Ausgegeben]);
        $loan->status = LoanStatus::Zurueckgegeben;
        $loan->returned_at = now();
        $loan->save();

        $newLoan = Loan::factory()->for($device)->for($user)->create();

        $this->assertSame(2, $device->loans()->count());
        $this->assertTrue($device->activeLoan->is($newLoan));
    }

    public function test_device_gets_qr_token_and_default_status(): void
    {
        $device = Device::factory()->create();

        $this->assertTrue(Str::isUuid($device->qr_token));
        $this->assertSame('verfuegbar', $device->status->value);
    }
}
