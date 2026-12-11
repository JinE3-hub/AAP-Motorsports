<?php

namespace App\Http\Controllers;

use App\Models\MotorsportApplication;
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
            'verifyUrl' => route('licenses.verify', $token),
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
}
