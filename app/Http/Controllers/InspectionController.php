<?php

namespace App\Http\Controllers;

use App\Enums\InspectionResult;
use App\Exceptions\InspectionException;
use App\Http\Requests\StoreInspectionRequest;
use App\Models\Device;
use App\Models\Inspection;
use App\Services\InspectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InspectionController extends Controller
{
    public const TABS = [
        'ueberfaellig' => 'Überfällig',
        'bald' => 'Fällig in 30 Tagen',
        'alle' => 'Alle prüfpflichtigen',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Inspection::class);

        $tab = $this->queryString($request, 'tab');
        $tab = array_key_exists($tab, self::TABS) ? $tab : 'ueberfaellig';

        $devices = Device::inspectionWindow($tab)
            ->with(['category', 'activeLoan.user', 'latestInspection'])
            ->orderBy('next_inspection_due')
            ->orderBy('inventory_number')
            ->paginate(25)
            ->withQueryString();

        return view('inspections.index', [
            'devices' => $devices,
            'tab' => $tab,
            'tabs' => self::TABS,
            'counts' => collect(self::TABS)->map(fn ($label, $key) => Device::inspectionWindow($key)->count()),
        ]);
    }

    public function store(StoreInspectionRequest $request, Device $device, InspectionService $inspections): RedirectResponse
    {
        Gate::authorize('create', Inspection::class);

        $result = InspectionResult::from($request->validated('result'));

        try {
            $inspections->record($device, $request->user(), $request->validated('inspected_at'), $result, $request->validated('notes'));
        } catch (InspectionException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $result === InspectionResult::Bestanden
            ? "Prüfung für {$device->inventory_number} erfasst. Nächste Prüfung: {$device->fresh()->next_inspection_due->format('d.m.Y')}."
            : "Prüfung für {$device->inventory_number} erfasst: nicht bestanden. Defektmeldung angelegt.";

        return back()->with('success', $message);
    }
}
