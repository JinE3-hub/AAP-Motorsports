<?php

namespace App\Services;

use App\Models\MotorsportApplication;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time code that proves the applicant owns the mobile number on the application.
 * Kept in the cache per application, as a keyed hash (never the code itself).
 */
class MobileOtp
{
    public const LENGTH = 6;

    public const EXPIRES_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    private const MAX_SENDS = 5;

    private const SENDS_WINDOW_SECONDS = 1800;

    public function __construct(private PromoTexter $sms) {}

    /** @return array{ok: bool, message: string, code: ?string} code is returned only while SMS is off (local preview) */
    public function send(MotorsportApplication $application, string $ip): array
    {
        if ($wait = $this->cooldownRemaining($application)) {
            return $this->result(false, "Please wait {$wait} seconds before requesting a new code.");
        }

        foreach ($this->sendLimiterKeys($application, $ip) as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_SENDS)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                return $this->result(false, "Too many codes requested. Please try again in {$minutes} minute(s).");
            }
        }

        $code = str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::EXPIRES_MINUTES);

        Cache::put($this->codeKey($application), [
            'hash' => $this->hash($application, $code),
            'attempts' => 0,
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);
        Cache::put($this->cooldownKey($application), now()->addSeconds(self::RESEND_SECONDS)->getTimestamp(), self::RESEND_SECONDS);

        if (! $this->sms->sendOtp($application->mobile_no, $code)) {
            $this->forget($application);

            return $this->result(false, 'We could not send the code right now. Please try again in a moment.');
        }

        foreach ($this->sendLimiterKeys($application, $ip) as $key) {
            RateLimiter::hit($key, self::SENDS_WINDOW_SECONDS);
        }

        return $this->result(true, 'A new code has been sent.', $this->sms->enabled() ? null : $code);
    }

    /** @return 'ok'|'wrong'|'expired'|'locked' */
    public function verify(MotorsportApplication $application, string $code): string
    {
        $stored = Cache::get($this->codeKey($application));

        if (! $stored || $stored['expires_at'] < now()->getTimestamp()) {
            return 'expired';
        }

        if (hash_equals($stored['hash'], $this->hash($application, $code))) {
            $this->forget($application);

            return 'ok';
        }

        $stored['attempts']++;
        if ($stored['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($this->codeKey($application));

            return 'locked';
        }

        Cache::put($this->codeKey($application), $stored, Carbon::createFromTimestamp($stored['expires_at']));

        return 'wrong';
    }

    public function attemptsLeft(MotorsportApplication $application): int
    {
        return self::MAX_ATTEMPTS - (int) (Cache::get($this->codeKey($application))['attempts'] ?? 0);
    }

    public function hasActiveCode(MotorsportApplication $application): bool
    {
        return $this->expiresAt($application) !== null;
    }

    /** Unix time the active code expires, or null when there is none. */
    public function expiresAt(MotorsportApplication $application): ?int
    {
        $expires = Cache::get($this->codeKey($application))['expires_at'] ?? null;

        return $expires && $expires > now()->getTimestamp() ? $expires : null;
    }

    public function cooldownRemaining(MotorsportApplication $application): int
    {
        $until = Cache::get($this->cooldownKey($application));

        return $until ? max(0, $until - now()->getTimestamp()) : 0;
    }

    public function forget(MotorsportApplication $application): void
    {
        Cache::forget($this->codeKey($application));
        Cache::forget($this->cooldownKey($application));
    }

    private function hash(MotorsportApplication $application, string $code): string
    {
        return hash_hmac('sha256', $application->application_id.'|'.$code, (string) config('app.key'));
    }

    private function codeKey(MotorsportApplication $application): string
    {
        return 'ms-otp:'.$application->application_id;
    }

    private function cooldownKey(MotorsportApplication $application): string
    {
        return 'ms-otp-cooldown:'.$application->application_id;
    }

    /** @return array<int, string> */
    private function sendLimiterKeys(MotorsportApplication $application, string $ip): array
    {
        return ['ms-otp-send:app:'.$application->application_id, 'ms-otp-send:ip:'.$ip];
    }

    private function result(bool $ok, string $message, ?string $code = null): array
    {
        return ['ok' => $ok, 'message' => $message, 'code' => $code];
    }
}
