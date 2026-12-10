<?php

namespace App\Http\Controllers;

use App\Enums\DefectStatus;
use App\Http\Requests\StoreDefectReportRequest;
use App\Http\Requests\UpdateDefectStatusRequest;
use App\Models\DefectReport;
use App\Models\Device;
use App\Services\DefectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DefectReportController extends Controller
{
    public function __construct(private readonly DefectService $defects) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DefectReport::class);

        $status = DefectStatus::tryFrom($this->queryString($request, 'status'));

        $reports = DefectReport::query()
            ->with(['device.category', 'reporter', 'resolver'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE status WHEN 'offen' THEN 0 WHEN 'in_bearbeitung' THEN 1 ELSE 2 END")
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('defects.index', [
            'reports' => $reports,
            'statuses' => DefectStatus::cases(),
            'currentStatus' => $status,
        ]);
    }

    public function store(StoreDefectReportRequest $request, Device $device): RedirectResponse
    {
        Gate::authorize('create', DefectReport::class);

        $this->defects->report($device, $request->user(), $request->validated('description'));

        return back()->with('success', "Defekt an Gerät {$device->inventory_number} gemeldet.");
    }

    public function updateStatus(UpdateDefectStatusRequest $request, DefectReport $defectReport): RedirectResponse
    {
        Gate::authorize('update', $defectReport);

        $status = DefectStatus::from($request->validated('status'));
        $this->defects->updateStatus($defectReport, $status, $request->user());

        $action = match ($status) {
            DefectStatus::Erledigt => 'erledigt',
            DefectStatus::InBearbeitung => 'in Bearbeitung genommen',
            DefectStatus::Offen => 'wieder geöffnet',
        };

        return back()->with('success', "Meldung #{$defectReport->id} {$action}.");
    }
}
