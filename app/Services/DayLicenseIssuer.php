<?php

namespace App\Services;

use App\Mail\DayLicenseIssued;
use App\Models\MotorsportApplication;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DayLicenseIssuer
{
    /** The email is only a backup copy of the link, so a mail failure must not block the license. */
    public function issue(MotorsportApplication $application): void
    {
        $alreadyIssued = $application->isLicensed();
        $application->issueLicense();

        if ($alreadyIssued) {
            return;
        }

        try {
            Mail::to($application->email)->send(new DayLicenseIssued($application));
        } catch (Throwable $e) {
            Log::warning('Day License email failed', ['reference_no' => $application->reference_no, 'error' => $e->getMessage()]);
        }
    }
}
