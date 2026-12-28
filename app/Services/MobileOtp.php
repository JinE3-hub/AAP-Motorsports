<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time code that proves the applicant owns the mobile number on their application draft.
 * Kept in the cache per draft id, as a keyed hash (never the code itself).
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
    public function send(string $subject, string $mobile, string $ip): array
    {
        if ($wait = $this->cooldownRemaining($subject)) {
            return $this->result(false, "Please wait {$wait} seconds before requesting a new code.");
        }

        foreach ($this->sendLimiterKeys($subject, $ip) as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_SENDS)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                return $this->result(false, "Too many codes requested. Please try again in {$minutes} minute(s).");
            }
        }

        $code = str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::EXPIRES_MINUTES);

        Cache::put($this->codeKey($subject), [
            'hash' => $this->hash($subject, $code),
            'attempts' => 0,
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);
        Cache::put($this->cooldownKey($subject), now()->addSeconds(self::RESEND_SECONDS)->getTimestamp(), self::RESEND_SECONDS);

        if (! $this->sms->sendOtp($mobile, $code)) {
            $this->forget($subject);

            return $this->result(false, 'We could not send the code right now. Please try again in a moment.');
        }

        foreach ($this->sendLimiterKeys($subject, $ip) as $key) {
            RateLimiter::hit($key, self::SENDS_WINDOW_SECONDS);
        }

        return $this->result(true, 'A new code has been sent.', $this->sms->enabled() ? null : $code);
    }

    /** @return 'ok'|'wrong'|'expired'|'locked' */
    public function verify(string $subject, string $code): string
    {
        $stored = Cache::get($this->codeKey($subject));

        if (! $stored || $stored['expires_at'] < now()->getTimestamp()) {
            return 'expired';
        }

        if (hash_equals($stored['hash'], $this->hash($subject, $code))) {
            $this->forget($subject);

            return 'ok';
        }

        $stored['attempts']++;
        if ($stored['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($this->codeKey($subject));

            return 'locked';
        }

        Cache::put($this->codeKey($subject), $stored, Carbon::createFromTimestamp($stored['expires_at']));

        return 'wrong';
    }

    public function attemptsLeft(string $subject): int
    {
        return self::MAX_ATTEMPTS - (int) (Cache::get($this->codeKey($subject))['attempts'] ?? 0);
    }

    public function hasActiveCode(string $subject): bool
    {
        return $this->expiresAt($subject) !== null;
    }

    /** Unix time the active code expires, or null when there is none. */
    public function expiresAt(string $subject): ?int
    {
        $expires = Cache::get($this->codeKey($subject))['expires_at'] ?? null;

        return $expires && $expires > now()->getTimestamp() ? $expires : null;
    }

    public function cooldownRemaining(string $subject): int
    {
        $until = Cache::get($this->cooldownKey($subject));

        return $until ? max(0, $until - now()->getTimestamp()) : 0;
    }

    public function forget(string $subject): void
    {
        Cache::forget($this->codeKey($subject));
        Cache::forget($this->cooldownKey($subject));
    }

    private function hash(string $subject, string $code): string
    {
        return hash_hmac('sha256', $subject.'|'.$code, (string) config('app.key'));
    }

    private function codeKey(string $subject): string
    {
        return 'ms-otp:'.$subject;
    }

    private function cooldownKey(string $subject): string
    {
        return 'ms-otp-cooldown:'.$subject;
    }

    /** @return array<int, string> */
    private function sendLimiterKeys(string $subject, string $ip): array
    {
        return ['ms-otp-send:draft:'.$subject, 'ms-otp-send:ip:'.$ip];
    }

    private function result(bool $ok, string $message, ?string $code = null): array
    {
        return ['ok' => $ok, 'message' => $message, 'code' => $code];
    }
}
