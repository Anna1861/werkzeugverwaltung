<?php

namespace App\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Http\Requests\StoreDeviceRequest;
use App\Http\Requests\UpdateDeviceRequest;
use App\Models\Category;
use App\Models\Device;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Device::class);

        $search = trim((string) $request->query('search'));
        $status = DeviceStatus::tryFrom((string) $request->query('status'));
        $categoryId = $request->integer('category') ?: null;

        $devices = Device::query()
            ->with(['category', 'activeLoan.user'])
            ->filter($search, $status, $categoryId)
            ->orderBy('inventory_number')
            ->paginate(15)
            ->withQueryString();

        return view('devices.index', [
            'devices' => $devices,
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

        $device = Device::create($request->deviceData());

        return redirect()->route('devices.show', $device)
            ->with('success', "Gerät {$device->inventory_number} wurde angelegt.");
    }

    public function show(Device $device, QrCodeService $qr): View
    {
        Gate::authorize('view', $device);

        $device->load(['category', 'activeLoan.user']);

        return view('devices.show', [
            'device' => $device,
            'qrSvg' => $qr->forDevice($device),
            'inspections' => $device->inspections()->with('inspector')->latest('inspected_at')->latest('id')->get(),
            'defects' => $device->defectReports()
                ->with(['reporter', 'resolver'])
                ->orderByRaw("CASE WHEN status = 'erledigt' THEN 1 ELSE 0 END")
                ->latest()
                ->latest('id')
                ->get(),
            'loans' => $device->loans()->with(['user', 'issuer', 'receiver'])->latest('requested_at')->latest('id')->get(),
        ]);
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

        $device->update($request->deviceData());

        return redirect()->route('devices.show', $device)
            ->with('success', "Gerät {$device->inventory_number} wurde gespeichert.");
    }

    public function destroy(Device $device): RedirectResponse
    {
        Gate::authorize('delete', $device);

        $device->delete();

        return redirect()->route('devices.index')
            ->with('success', "Gerät {$device->inventory_number} wurde gelöscht.");
    }
}
