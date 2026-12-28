<?php

namespace App\Livewire;

use App\Models\MotorsportApplication;
use App\Services\DayLicenseIssuer;
use App\Services\MobileOtp;
use Livewire\Component;

/** Step 2: the applicant proves the mobile number is theirs with a one-time SMS code. */
class VerifyMobile extends Component
{
    public MotorsportApplication $application;

    public string $code = '';

    public bool $changingNumber = false;

    public string $new_mobile_no = '';

    /** Shown only while SMS is off in local, so the flow can be tried without a phone. */
    public ?string $previewCode = null;

    public ?string $notice = null;

    public function mount(MotorsportApplication $application, MobileOtp $otp)
    {
        $this->application = $application;

        if ($application->status !== MotorsportApplication::STATUS_PENDING_OTP) {
            return $this->redirectRoute('applications.submitted', $application);
        }

        if ($application->belongsToThisBrowser() && ! $otp->hasActiveCode($application)) {
            $this->deliver($otp);
        }
    }

    public function verify(MobileOtp $otp, DayLicenseIssuer $licenses)
    {
        if (! $this->canAct()) {
            return null;
        }

        $this->code = preg_replace('/\D/', '', $this->code);
        $this->validate(
            ['code' => ['required', 'digits:'.MobileOtp::LENGTH]],
            ['code.required' => 'Enter the 6-digit code.', 'code.digits' => 'Enter all 6 digits of the code.'],
        );

        $result = $otp->verify($this->application, $this->code);

        if ($result === 'ok') {
            $this->application->update(['status' => MotorsportApplication::STATUS_OTP_VERIFIED]);

            if (config('services.motorsports.payment_enabled')) {
                return $this->redirectRoute('applications.submitted', $this->application);
            }

            $licenses->issue($this->application);

            return $this->redirectRoute('licenses.show', $this->application->license_token);
        }

        $this->code = '';
        $this->dispatch('otp-reset');
        $left = $otp->attemptsLeft($this->application);
        $this->addError('code', match ($result) {
            'wrong' => "That code is incorrect. {$left} ".($left === 1 ? 'try' : 'tries').' left.',
            'expired' => 'This code has expired. Please send a new one.',
            'locked' => 'Too many incorrect tries, so this code was cancelled. Please send a new one.',
        });

        return null;
    }

    public function resend(MobileOtp $otp): void
    {
        if ($this->canAct()) {
            $this->code = '';
            $this->dispatch('otp-reset');
            $this->deliver($otp);
        }
    }

    public function startChangingNumber(): void
    {
        $this->changingNumber = true;
        $this->new_mobile_no = '';
        $this->resetErrorBag();
    }

    public function cancelChangingNumber(): void
    {
        $this->changingNumber = false;
        $this->resetErrorBag();
    }

    public function changeNumber(MobileOtp $otp): void
    {
        if (! $this->canAct()) {
            return;
        }

        $this->new_mobile_no = preg_replace('/[\s\-()]/', '', $this->new_mobile_no);
        $this->validate(
            ['new_mobile_no' => ['required', MotorsportApplication::MOBILE_RULE]],
            ['new_mobile_no.required' => 'Enter your mobile number.', 'new_mobile_no.regex' => 'Enter a PH mobile number, e.g. 917 123 4567.'],
        );

        $mobile = MotorsportApplication::formatMobile($this->new_mobile_no);
        if ($mobile === MotorsportApplication::formatMobile((string) $this->application->mobile_no)) {
            $this->addError('new_mobile_no', 'That is already the number on your application.');

            return;
        }

        $this->application->update(['mobile_no' => $mobile]);
        $otp->forget($this->application);
        $this->changingNumber = false;
        $this->code = '';
        $this->dispatch('otp-reset');
        $this->deliver($otp);
    }

    private function deliver(MobileOtp $otp): void
    {
        $sent = $otp->send($this->application, request()->ip());

        if (app()->isLocal() && $sent['code']) {
            $this->previewCode = $sent['code'];
        }
        $this->notice = $sent['ok'] ? 'We sent a 6-digit code to '.$this->application->maskedMobile().'.' : null;
        if (! $sent['ok']) {
            $this->addError('send', $sent['message']);
        }
    }

    private function canAct(): bool
    {
        $this->application->refresh();

        return $this->application->belongsToThisBrowser()
            && $this->application->status === MotorsportApplication::STATUS_PENDING_OTP;
    }

    public function render(MobileOtp $otp)
    {
        return view('livewire.verify-mobile', [
            'mine' => $this->application->belongsToThisBrowser(),
            'expiresAt' => $otp->expiresAt($this->application),
            'cooldown' => $otp->cooldownRemaining($this->application),
            'showPreview' => $this->previewCode !== null,
        ])->title('Verify your mobile · AAP Motorsports');
    }
}
