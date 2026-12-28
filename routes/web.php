<?php

use App\Http\Controllers\IdPhotoController;
use App\Http\Controllers\LicenseController;
use App\Livewire\EventApplication;
use App\Livewire\VerifyMobile;
use App\Models\DisciplineType;
use App\Models\MotorsportApplication;
use App\Services\DayLicenseIssuer;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', [
    // The landing page still opens if the shared Central DB is unreachable; the chips just hide.
    'disciplines' => rescue(fn () => DisciplineType::active()->forEvents()->orderBy('name')->pluck('name'), collect(), false),
    'paying' => (bool) config('services.motorsports.payment_enabled'),
]))->name('home');

// The target of the event QR codes printed from Mobility X → CMS → Motorsports.
Route::get('/events/{token}', EventApplication::class)
    ->where('token', '[A-Za-z0-9]{40}')
    ->name('events.apply');

// Step 2: verify the mobile number with a one-time SMS code; the application is saved only after this.
Route::get('/events/{token}/verify', VerifyMobile::class)
    ->where('token', '[A-Za-z0-9]{40}')
    ->name('events.verify');

// Applications saved before the OTP step existed as a draft: start again from the event form.
Route::get('/applications/{application}/verify', fn (MotorsportApplication $application) => $application->event?->qr_token
    ? redirect()->route('events.apply', $application->event->qr_token)
    : redirect()->route('home')
)->where('application', MotorsportApplication::REFERENCE_PATTERN)->name('applications.verify');

Route::get('/applications/{application}/submitted', function (MotorsportApplication $application, DayLicenseIssuer $licenses) {
    if (! $application->belongsToThisBrowser()) {
        // The reference no. alone must never reveal the license link.
        return view('applications.submitted', ['application' => $application]);
    }

    if ($application->status === MotorsportApplication::STATUS_PENDING_OTP) {
        return redirect()->route('applications.verify', $application);
    }
    if ($application->status === MotorsportApplication::STATUS_OTP_VERIFIED && ! config('services.motorsports.payment_enabled')) {
        $licenses->issue($application);
    }
    if ($application->isLicensed()) {
        return redirect()->route('licenses.show', $application->license_token);
    }

    return view('applications.submitted', ['application' => $application]);
})->where('application', MotorsportApplication::REFERENCE_PATTERN)->name('applications.submitted');

// The last step: the racer's Day License, and the check marshals reach by scanning its QR.
Route::controller(LicenseController::class)->where(['token' => '[A-Za-z0-9]{40}'])->group(function () {
    Route::get('/license/{token}', 'show')->name('licenses.show');
    Route::get('/license/{token}/photo', 'photo')->name('licenses.photo');
    Route::get('/verify/{token}', 'verify')->name('licenses.verify');
});

// Applicants' ID photos for staff in Mobility X → CMS → Event Applicants, through signed links only.
Route::get('/media/id-photo/{application}', IdPhotoController::class)
    ->where('application', MotorsportApplication::REFERENCE_PATTERN)
    ->name('media.id-photo');
