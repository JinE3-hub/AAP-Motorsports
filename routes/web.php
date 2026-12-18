<?php

use App\Http\Controllers\EventImageController;
use App\Http\Controllers\IdPhotoController;
use App\Http\Controllers\LicenseController;
use App\Livewire\EventApplication;
use App\Livewire\VerifyMobile;
use App\Models\DisciplineType;
use App\Models\MotorsportApplication;
use App\Models\MotorsportEvent;
use App\Services\DayLicenseIssuer;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', fn () => view('home', [
    // The landing page still opens if the shared Central DB is unreachable; the chips just hide.
    'disciplines' => rescue(fn () => DisciplineType::active()->forEvents()->orderBy('name')->pluck('name'), collect(), false),
    'paying' => (bool) config('services.motorsports.payment_enabled'),
    'heroStyle' => rescue(fn () => MotorsportEvent::latestHeroStyle(), '', false),
]))->name('home');

// Event header photos the Mobility X CMS writes into storage/app/public. Only that folder is served.
Route::get('/media/{path}', function (string $path) {
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
})->where('path', 'motorsports/events/[A-Za-z0-9_-]+\.(jpe?g|png|webp)')->name('media');

// The CMS runs on another server, so it sends those photos here, signed with MOTORSPORTS_MEDIA_KEY.
Route::post('/media/events', [EventImageController::class, 'store'])->name('media.events.store');
Route::delete('/media/events', [EventImageController::class, 'destroy'])->name('media.events.destroy');

// The target of the event QR codes printed from Mobility X → CMS → Motorsports.
Route::get('/events/{token}', EventApplication::class)
    ->where('token', '[A-Za-z0-9]{40}')
    ->name('events.apply');

// Step 2: verify the mobile number with a one-time SMS code.
Route::get('/applications/{application}/verify', VerifyMobile::class)
    ->where('application', 'MS-\d{6}-[A-Z0-9]{6}')
    ->name('applications.verify');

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
})->where('application', 'MS-\d{6}-[A-Z0-9]{6}')->name('applications.submitted');

// The last step: the racer's Day License, and the check marshals reach by scanning its QR.
Route::controller(LicenseController::class)->where(['token' => '[A-Za-z0-9]{40}'])->group(function () {
    Route::get('/license/{token}', 'show')->name('licenses.show');
    Route::get('/license/{token}/photo', 'photo')->name('licenses.photo');
    Route::get('/verify/{token}', 'verify')->name('licenses.verify');
});

// Applicants' ID photos for staff in Mobility X → CMS → Event Applicants, through signed links only.
Route::get('/media/id-photo/{application}', IdPhotoController::class)
    ->where('application', 'MS-\d{6}-[A-Z0-9]{6}')
    ->name('media.id-photo');
