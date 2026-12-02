<?php

namespace App\Http\Controllers;

use App\Enums\LoanStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyDevicesController extends Controller
{
    public function __invoke(Request $request): View
    {
        $loans = $request->user()->loans()
            ->with('device.category')
            ->whereIn('status', LoanStatus::active())
            ->orderBy('requested_at')
            ->get();

        return view('loans.mine', [
            'requested' => $loans->where('status', LoanStatus::Angefragt),
            'issued' => $loans->where('status', LoanStatus::Ausgegeben),
        ]);
    }
}
