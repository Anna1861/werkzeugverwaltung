<?php

namespace App\Http\Controllers;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LabelController extends Controller
{
    private const MAX_LABELS = 200;

    /**
     * Druckansicht für QR-Etiketten. Auswahl per ?ids[]=… oder
     * dieselben Filter wie die Geräteliste (search, status, category).
     */
    public function __invoke(Request $request, QrCodeService $qr): View
    {
        $ids = array_filter(array_map('intval', (array) $request->query('ids', [])));
        $search = $this->queryString($request, 'search');
        $status = DeviceStatus::tryFrom($this->queryString($request, 'status'));
        $categoryId = (int) $this->queryString($request, 'category') ?: null;

        $devices = Device::query()
            ->when(
                $ids,
                fn ($query) => $query->whereKey($ids),
                fn ($query) => $query->filter($search, $status, $categoryId),
            )
            ->orderBy('inventory_number')
            ->limit(self::MAX_LABELS)
            ->get();

        return view('devices.labels', [
            'labels' => $devices->map(fn (Device $device) => [
                'device' => $device,
                'svg' => $qr->forDevice($device, 120),
            ]),
        ]);
    }
}
