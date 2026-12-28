<?php

namespace App\Http\Controllers;

use App\Models\MotorsportApplication;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The racer's Day License and the page marshals reach by scanning its gate QR; both keyed by the secret token. */
class LicenseController extends Controller
{
    public function show(string $token): View
    {
        $application = $this->licensed($token);

        return view('licenses.show', [
            'application' => $application,
            'event' => $application->event,
            'state' => $application->licenseState(),
            'qrSvg' => $this->qrSvg(route('licenses.verify', $token)),
        ]);
    }

    public function verify(string $token): View
    {
        $application = $this->licensed($token);

        return view('licenses.verify', [
            'application' => $application,
            'event' => $application->event,
            'state' => $application->licenseState(),
            'checkedAt' => now(),
        ]);
    }

    public function photo(string $token): StreamedResponse
    {
        $application = $this->licensed($token);
        abort_unless(Storage::disk('local')->exists($application->id_photo_path), 404);

        return Storage::disk('local')->response($application->id_photo_path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    private function licensed(string $token): MotorsportApplication
    {
        return MotorsportApplication::byLicenseToken($token)->whereNotNull('license_no')->firstOrFail();
    }

    /** Drawn on the server so the card on screen and its saved image carry the same QR. */
    private function qrSvg(string $url): string
    {
        $style = new RendererStyle(240, 1, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 47, 108)));
        $svg = (new Writer(new ImageRenderer($style, new SvgImageBackEnd)))->writeString($url);

        return trim(preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }
}
