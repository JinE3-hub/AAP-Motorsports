<?php

namespace App\Services;

use App\Models\MotorsportApplication;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Sends the applicant's one-time code by SMS through PromoTexter. */
class PromoTexter
{
    private const ENDPOINT = 'https://api.promotexter.com/sms/send';

    public function enabled(): bool
    {
        return (bool) config('services.promotexter.enabled');
    }

    /** @param string $mobile +639XXXXXXXXX (older applications: 09XXXXXXXXX) */
    public function sendOtp(string $mobile, string $code): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        $to = MotorsportApplication::formatMobile($mobile);

        try {
            $response = Http::asForm()->timeout(30)->post(self::ENDPOINT, [
                'apiKey' => config('services.promotexter.api_key'),
                'apiSecret' => config('services.promotexter.api_secret'),
                'from' => config('services.promotexter.sender_id'),
                'to' => $to,
                'text' => "Your AAP Motorsports verification code is {$code}. It expires in 10 minutes. Do not share this code with anyone.",
            ]);

            $sent = $response->successful() && $response->json('data.id') !== null;

            // The masked number only: never the code.
            Log::log($sent ? 'info' : 'warning', 'Motorsports OTP SMS '.($sent ? 'sent' : 'not accepted'), [
                'to' => substr($to, 0, 6).'****'.substr($to, -3),
                'status' => $response->status(),
            ]);

            return $sent;
        } catch (Throwable $e) {
            Log::warning('Motorsports OTP SMS failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
