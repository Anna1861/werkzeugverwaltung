<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\RedirectResponse;

class QrController extends Controller
{
    /**
     * Ziel der QR-Codes: /g/{qr_token} → Gerätedetailseite.
     */
    public function __invoke(string $qrToken): RedirectResponse
    {
        $device = Device::where('qr_token', $qrToken)->firstOrFail();

        return redirect()->route('devices.show', $device);
    }
}
