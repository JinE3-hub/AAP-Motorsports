<?php

namespace App\Livewire;

use App\Models\MotorsportApplication;
use App\Services\ApplicationDraft;
use App\Services\DayLicenseIssuer;
use App\Services\MobileOtp;
use Livewire\Component;

/**
 * Step 2: the applicant proves the mobile number is theirs with a one-time SMS code.
 * The application is saved only once the code is correct; until then it is a session draft.
 */
class VerifyMobile extends Component
{
    public string $token;

    public string $code = '';

    public bool $changingNumber = false;

    public string $new_mobile_no = '';

    /** Shown only while SMS is off in local, so the flow can be tried without a phone. */
    public ?string $previewCode = null;

    public ?string $notice = null;

    public function mount(string $token, MobileOtp $otp)
    {
        $this->token = $token;
        $draft = ApplicationDraft::for($token);

        if (! $draft) {
            return $this->backToForm();
        }

        if (! $otp->hasActiveCode($draft['id'])) {
            $this->deliver($otp, $draft);
        }
    }

    public function verify(MobileOtp $otp, DayLicenseIssuer $licenses)
    {
        $draft = ApplicationDraft::for($this->token);
        if (! $draft) {
            return $this->backToForm();
        }

        $this->code = preg_replace('/\D/', '', $this->code);
        $this->validate(
            ['code' => ['required', 'digits:'.MobileOtp::LENGTH]],
            ['code.required' => 'Enter the 6-digit code.', 'code.digits' => 'Enter all 6 digits of the code.'],
        );

        $result = $otp->verify($draft['id'], $this->code);

        if ($result === 'ok') {
            $application = ApplicationDraft::complete($draft);

            if (config('services.motorsports.payment_enabled')) {
                return $this->redirectRoute('applications.submitted', $application);
            }

            $licenses->issue($application);

            return $this->redirectRoute('licenses.show', $application->license_token);
        }

        $this->code = '';
        $this->dispatch('otp-reset');
        $left = $otp->attemptsLeft($draft['id']);
        $this->addError('code', match ($result) {
            'wrong' => "That code is incorrect. {$left} ".($left === 1 ? 'try' : 'tries').' left.',
            'expired' => 'This code has expired. Please send a new one.',
            'locked' => 'Too many incorrect tries, so this code was cancelled. Please send a new one.',
        });

        return null;
    }

    public function resend(MobileOtp $otp)
    {
        $draft = ApplicationDraft::for($this->token);
        if (! $draft) {
            return $this->backToForm();
        }

        $this->code = '';
        $this->dispatch('otp-reset');
        $this->deliver($otp, $draft);

        return null;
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

    public function changeNumber(MobileOtp $otp)
    {
        $draft = ApplicationDraft::for($this->token);
        if (! $draft) {
            return $this->backToForm();
        }

        $this->new_mobile_no = preg_replace('/[\s\-()]/', '', $this->new_mobile_no);
        $this->validate(
            ['new_mobile_no' => ['required', MotorsportApplication::MOBILE_RULE]],
            ['new_mobile_no.required' => 'Enter your mobile number.', 'new_mobile_no.regex' => 'Enter a PH mobile number, e.g. 917 123 4567.'],
        );

        $mobile = MotorsportApplication::formatMobile($this->new_mobile_no);
        if ($mobile === $draft['attributes']['mobile_no']) {
            $this->addError('new_mobile_no', 'That is already the number on your application.');

            return null;
        }

        ApplicationDraft::changeMobile($mobile);
        $otp->forget($draft['id']);
        $this->changingNumber = false;
        $this->code = '';
        $this->dispatch('otp-reset');
        $this->deliver($otp, ApplicationDraft::for($this->token));

        return null;
    }

    private function deliver(MobileOtp $otp, array $draft): void
    {
        $application = MotorsportApplication::fromDraft($draft);
        $sent = $otp->send($draft['id'], $application->mobile_no, request()->ip());

        if (app()->isLocal() && $sent['code']) {
            $this->previewCode = $sent['code'];
        }
        $this->notice = $sent['ok'] ? 'We sent a 6-digit code to '.$application->maskedMobile().'.' : null;
        if (! $sent['ok']) {
            $this->addError('send', $sent['message']);
        }
    }

    private function backToForm()
    {
        session()->flash('ms_draft_expired', true);

        return $this->redirectRoute('events.apply', $this->token);
    }

    public function render(MobileOtp $otp)
    {
        $draft = ApplicationDraft::for($this->token);

        return view('livewire.verify-mobile', [
            'application' => $draft ? MotorsportApplication::fromDraft($draft) : new MotorsportApplication,
            'expiresAt' => $draft ? $otp->expiresAt($draft['id']) : null,
            'cooldown' => $draft ? $otp->cooldownRemaining($draft['id']) : 0,
            'showPreview' => $this->previewCode !== null,
        ])->title('Verify your mobile · AAP Motorsports');
    }
}
