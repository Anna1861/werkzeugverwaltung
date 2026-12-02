<?php

namespace App\Services;

use App\Models\Device;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR-Codes als SVG (ohne Imagick/GD).
 */
class QrCodeService
{
    public function svg(string $content, int $size = 160): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));

        // XML-Deklaration entfernen, damit das SVG inline eingebettet werden kann.
        return trim(preg_replace('/^<\?xml[^>]*\?>\s*/', '', $writer->writeString($content)));
    }

    public function forDevice(Device $device, int $size = 160): string
    {
        return $this->svg(route('qr.show', $device->qr_token), $size);
    }
}
