<?php

namespace App\Services;

use App\Models\MotorsportApplication;
use App\Models\MotorsportEvent;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The filled-in form, held in the session until the racer verifies their mobile number.
 * Nothing reaches the database before then, so abandoned registrations leave no rows behind.
 */
class ApplicationDraft
{
    public const PENDING_DIR = 'motorsports/id-photos/pending';

    private const PHOTO_DIR = 'motorsports/id-photos';

    private const SESSION_KEY = 'ms_draft';

    private const PENDING_PHOTO_HOURS = 24;

    public static function start(MotorsportEvent $event, UploadedFile $photo, array $attributes): void
    {
        self::discard();
        self::prunePendingPhotos();

        self::store([
            'id' => (string) Str::uuid(),
            'event_token' => $event->qr_token,
            'photo_path' => $photo->storeAs(self::PENDING_DIR, Str::uuid().'.'.$photo->extension(), 'local'),
            'attributes' => $attributes,
        ]);
    }

    /** The draft for this event, or null when there is none (or its photo was already cleaned up). */
    public static function for(string $eventToken): ?array
    {
        $draft = self::current();

        return $draft
            && $draft['event_token'] === $eventToken
            && Storage::disk('local')->exists($draft['photo_path'])
                ? $draft
                : null;
    }

    public static function changeMobile(string $mobile): void
    {
        if ($draft = self::current()) {
            $draft['attributes']['mobile_no'] = $mobile;
            self::store($draft);
        }
    }

    /** Saves the verified application, moves its photo out of pending and ends the draft. */
    public static function complete(array $draft): MotorsportApplication
    {
        $photoPath = self::PHOTO_DIR.'/'.basename($draft['photo_path']);

        $application = MotorsportApplication::createWithReferenceNo([
            'id_photo_path' => $photoPath,
            'status' => MotorsportApplication::STATUS_OTP_VERIFIED,
        ] + $draft['attributes']);

        Storage::disk('local')->move($draft['photo_path'], $photoPath);
        session()->forget(self::SESSION_KEY);
        session()->push('ms_applications', (int) $application->application_id);

        return $application;
    }

    public static function discard(): void
    {
        if ($draft = self::current()) {
            Storage::disk('local')->delete($draft['photo_path']);
        }

        session()->forget(self::SESSION_KEY);
    }

    private static function current(): ?array
    {
        $stored = session(self::SESSION_KEY);

        if (! is_string($stored)) {
            return null;
        }

        try {
            return Crypt::decrypt($stored);
        } catch (DecryptException) {
            return null;
        }
    }

    private static function store(array $draft): void
    {
        session()->put(self::SESSION_KEY, Crypt::encrypt($draft));
    }

    private static function prunePendingPhotos(): void
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subHours(self::PENDING_PHOTO_HOURS)->getTimestamp();

        foreach ($disk->files(self::PENDING_DIR) as $file) {
            if ($disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
            }
        }
    }
}
