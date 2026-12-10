<?php

namespace App\Http\Controllers;

use App\Exceptions\LoanException;
use App\Http\Requests\ConfirmReturnRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Models\Device;
use App\Models\Loan;
use App\Services\LoanService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loans) {}

    public function store(StoreLoanRequest $request, Device $device): RedirectResponse
    {
        Gate::authorize('create', Loan::class);

        return $this->attempt(
            fn () => $this->loans->request($device, $request->user(), $request->validated('purpose')),
            "Ausleihe für Gerät {$device->inventory_number} angefragt. Bitte im Lager abholen.",
        );
    }

    public function requestReturn(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('requestReturn', $loan);

        return $this->attempt(
            fn () => $this->loans->requestReturn($loan, $request->user()),
            'Rückgabe gemeldet. Bitte Gerät im Lager abgeben.',
        );
    }

    public function approve(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('approve', $loan);

        return $this->attempt(
            fn () => $this->loans->approve($loan, $request->user()),
            "Gerät {$loan->device->inventory_number} an {$loan->user->name} ausgegeben.",
        );
    }

    public function reject(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('reject', $loan);

        return $this->attempt(
            fn () => $this->loans->reject($loan, $request->user()),
            "Anfrage für Gerät {$loan->device->inventory_number} abgelehnt.",
        );
    }

    public function confirmReturn(ConfirmReturnRequest $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('confirmReturn', $loan);

        $defective = $request->boolean('defective');

        return $this->attempt(
            fn () => $this->loans->confirmReturn($loan, $request->user(), $request->validated('return_notes'), $defective),
            "Rücknahme von Gerät {$loan->device->inventory_number} bestätigt".($defective ? ', Gerät als defekt gemeldet.' : '.'),
        );
    }

    private function attempt(Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (LoanException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $success);
    }
}
