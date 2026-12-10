<?php

namespace App\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Enums\InspectionResult;
use App\Enums\LoanStatus;
use App\Http\Requests\StoreDeviceRequest;
use App\Http\Requests\UpdateDeviceRequest;
use App\Models\Category;
use App\Models\DefectReport;
use App\Models\Device;
use App\Models\Inspection;
use App\Models\Loan;
use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Device::class);

        $search = $this->queryString($request, 'search');
        $status = DeviceStatus::tryFrom($this->queryString($request, 'status'));
        $categoryId = (int) $this->queryString($request, 'category') ?: null;

        $devices = Device::query()
            ->with(['category', 'activeLoan.user'])
            ->filter($search, $status, $categoryId)
            ->orderBy('inventory_number')
            ->paginate(15)
            ->withQueryString();

        // Anzahl je Status für die Filter-Chips (Suche und Kategorie berücksichtigt)
        $statusCounts = Device::query()
            ->filter($search, null, $categoryId)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        return view('devices.index', [
            'devices' => $devices,
            'statusCounts' => $statusCounts,
            'categories' => Category::orderBy('name')->get(),
            'statuses' => DeviceStatus::cases(),
            'filters' => [
                'search' => $search,
                'status' => $status?->value,
                'category' => $categoryId,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Device::class);

        return view('devices.create', [
            'device' => new Device,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(StoreDeviceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Device::class);

        $device = new Device($request->deviceData());
        $device->category()->associate((int) $request->validated('category_id'));
        $device->save();

        return redirect()->route('devices.show', $device)
            ->with('success', "Gerät {$device->inventory_number} angelegt.");
    }

    public function show(Device $device, QrCodeService $qr): View
    {
        Gate::authorize('view', $device);

        $device->load(['category', 'activeLoan.user']);

        $inspections = $device->inspections()->with('inspector')->latest('inspected_at')->latest('id')->get();
        $defects = $device->defectReports()
            ->with(['reporter', 'resolver'])
            ->orderByRaw("CASE WHEN status = 'erledigt' THEN 1 ELSE 0 END")
            ->latest()
            ->latest('id')
            ->get();
        $loans = $device->loans()->with(['user', 'issuer', 'receiver'])->latest('requested_at')->latest('id')->get();

        return view('devices.show', [
            'device' => $device,
            'qrSvg' => $qr->forDevice($device),
            'inspections' => $inspections,
            'defects' => $defects,
            'loans' => $loans,
            'timeline' => $this->timeline($loans, $defects, $inspections),
        ]);
    }

    /**
     * Verlauf des Geräts aus Ausleihen, Defektmeldungen und Prüfungen, neueste zuerst.
     *
     * @param  Collection<int, Loan>  $loans
     * @param  Collection<int, DefectReport>  $defects
     * @param  Collection<int, Inspection>  $inspections
     * @return SupportCollection<int, array<string, mixed>>
     */
    private function timeline(Collection $loans, Collection $defects, Collection $inspections): SupportCollection
    {
        $events = collect();

        foreach ($loans as $loan) {
            $events->push(['at' => $loan->requested_at, 'icon' => 'hand', 'tone' => 'warning', 'title' => 'Ausleihe angefragt', 'meta' => $loan->user->name.($loan->purpose ? ' · '.$loan->purpose : '')]);
            if ($loan->issued_at) {
                $events->push(['at' => $loan->issued_at, 'icon' => 'package-check', 'tone' => 'primary', 'title' => 'An '.$loan->user->name.' ausgegeben', 'meta' => $loan->issuer ? 'von '.$loan->issuer->name : null]);
            }
            if ($loan->return_requested_at) {
                $events->push(['at' => $loan->return_requested_at, 'icon' => 'undo', 'tone' => 'neutral', 'title' => 'Rückgabe gemeldet', 'meta' => $loan->user->name]);
            }
            if ($loan->returned_at) {
                $events->push(['at' => $loan->returned_at, 'icon' => 'circle-check', 'tone' => 'success', 'title' => 'Rücknahme bestätigt', 'meta' => trim(($loan->receiver ? 'von '.$loan->receiver->name : '').($loan->return_notes ? ' · '.$loan->return_notes : ''), ' ·')]);
            }
            if ($loan->status === LoanStatus::Abgelehnt) {
                $events->push(['at' => $loan->updated_at, 'icon' => 'circle-x', 'tone' => 'neutral', 'title' => 'Anfrage abgelehnt', 'meta' => $loan->user->name]);
            }
        }

        foreach ($defects as $report) {
            $events->push(['at' => $report->created_at, 'icon' => 'triangle-alert', 'tone' => 'danger', 'title' => 'Defekt gemeldet', 'meta' => $report->reporter->name.' · '.Str::limit($report->description, 80)]);
            if ($report->resolved_at) {
                $events->push(['at' => $report->resolved_at, 'icon' => 'wrench', 'tone' => 'success', 'title' => 'Defekt erledigt', 'meta' => $report->resolver?->name]);
            }
        }

        foreach ($inspections as $inspection) {
            $passed = $inspection->result === InspectionResult::Bestanden;
            $events->push(['at' => $inspection->inspected_at, 'icon' => 'shield-check', 'tone' => $passed ? 'success' : 'danger', 'title' => $passed ? 'Prüfung bestanden' : 'Prüfung nicht bestanden', 'meta' => $inspection->inspector->name]);
        }

        return $events->sortByDesc(fn (array $event) => $event['at']->getTimestamp())->values();
    }

    public function edit(Device $device): View
    {
        Gate::authorize('update', $device);

        return view('devices.edit', [
            'device' => $device,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateDeviceRequest $request, Device $device): RedirectResponse
    {
        Gate::authorize('update', $device);

        $device->fill($request->deviceData());
        $device->category()->associate((int) $request->validated('category_id'));
        $device->save();

        return redirect()->route('devices.show', $device)
            ->with('success', "Änderungen an Gerät {$device->inventory_number} gespeichert.");
    }

    public function destroy(Device $device): RedirectResponse
    {
        Gate::authorize('delete', $device);

        $device->delete();

        return redirect()->route('devices.index')
            ->with('success', "Gerät {$device->inventory_number} gelöscht.");
    }
}
