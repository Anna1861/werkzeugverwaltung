<?php

namespace App\Http\Controllers;

use App\Enums\LoanStatus;
use App\Models\Loan;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function __invoke(): View
    {
        $with = ['device.category', 'user'];

        return view('loans.warehouse', [
            'requested' => Loan::with($with)
                ->where('status', LoanStatus::Angefragt)
                ->orderBy('requested_at')
                ->get(),
            'issued' => Loan::with($with)
                ->where('status', LoanStatus::Ausgegeben)
                ->orderByRaw('CASE WHEN return_requested_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('return_requested_at')
                ->orderBy('issued_at')
                ->get(),
        ]);
    }
}
