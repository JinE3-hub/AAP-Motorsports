<?php

namespace App\Livewire;

use App\Models\MotorsportApplication;
use App\Models\MotorsportEvent;
use App\Services\ApplicationDraft;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class EventApplication extends Component
{
    use WithFileUploads;

    private const MAX_SUBMITS = 5;

    private const DECAY_SECONDS = 600;

    public const MIN_AGE = 16;

    public MotorsportEvent $event;

    public $id_photo = null;

    public string $last_name = '';

    public string $first_name = '';

    public string $middle_name = '';

    public string $nickname = '';

    public string $address = '';

    public string $mobile_no = '';

    public string $email = '';

    public string $birthdate = '';

    public string $birthplace = '';

    public $discipline_type_id = '';

    public bool $confirm_accuracy = false;

    public bool $accept_no_refund = false;

    // Honeypot: hidden from people, filled in by naive bots.
    public string $website = '';

    public function mount(string $token): void
    {
        $this->event = MotorsportEvent::active()->where('qr_token', $token)->firstOrFail();

        $offered = $this->event->offeredDisciplines()->pluck('motorsports_discipline_types.discipline_type_id');
        if ($offered->count() === 1) {
            $this->discipline_type_id = $offered->first();
        }

        if (session('ms_draft_expired')) {
            $this->addError('form', 'Your session expired before the mobile number was verified. Please fill in the form again.');
        }
    }

    protected function rules(): array
    {
        return [
            'id_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'nickname' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:300'],
            // Typed after a "+63" prefix (9171234567); 0917… and +63917… are accepted too.
            'mobile_no' => ['required', MotorsportApplication::MOBILE_RULE],
            'email' => ['required', 'email:rfc', 'max:150'],
            'birthdate' => ['required', 'date', 'before_or_equal:'.$this->latestBirthdate()],
            'birthplace' => ['required', 'string', 'max:150'],
            'discipline_type_id' => [
                'required', 'integer',
                Rule::in($this->event->offeredDisciplines()->pluck('motorsports_discipline_types.discipline_type_id')->all()),
            ],
            'confirm_accuracy' => ['accepted'],
            'accept_no_refund' => ['accepted'],
        ];
    }

    protected function messages(): array
    {
        return [
            'id_photo.required' => 'Please upload a decent photo of yourself with a clear background.',
            'id_photo.max' => 'The photo must be 5 MB or smaller.',
            'mobile_no.regex' => 'Enter a PH mobile number, e.g. 917 123 4567.',
            'birthdate.before_or_equal' => 'You must be at least '.self::MIN_AGE.' years old to apply.',
            'discipline_type_id.required' => 'Please choose a discipline.',
            'discipline_type_id.in' => 'That discipline is no longer available. Please choose another.',
            'confirm_accuracy.accepted' => 'Please confirm that your information is true, complete and accurate.',
            'accept_no_refund.accepted' => 'Please acknowledge the no-refund policy.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'id_photo' => 'official photo',
            'nickname' => 'race nickname / callsign',
            'mobile_no' => 'mobile number',
            'discipline_type_id' => 'discipline',
        ];
    }

    public function updatedIdPhoto(): void
    {
        $this->validateOnly('id_photo');
    }

    public function updatedMobileNo(): void
    {
        $this->mobile_no = preg_replace('/[\s\-()]/', '', $this->mobile_no);

        if ($this->mobile_no === '') {
            $this->resetErrorBag('mobile_no');

            return;
        }

        $this->validateOnly('mobile_no');
    }

    public function submit()
    {
        if ($this->website !== '') {
            return null;
        }

        if (! $this->event->isOpen()) {
            $this->addError('form', 'This event is not accepting applications.');

            return null;
        }

        $limiterKey = 'motorsports-apply:'.request()->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_SUBMITS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);
            $this->addError('form', "Too many attempts. Please try again in {$minutes} minute(s).");

            return null;
        }
        RateLimiter::hit($limiterKey, self::DECAY_SECONDS);

        $this->mobile_no = preg_replace('/[\s\-()]/', '', $this->mobile_no);
        $this->nickname = trim($this->nickname);
        $data = $this->validate();

        $discipline = $this->event->offeredDisciplines()->findOrFail($data['discipline_type_id']);

        ApplicationDraft::start($this->event, $this->id_photo, [
            'event_id' => $this->event->event_id,
            'last_name' => Str::upper(trim($data['last_name'])),
            'first_name' => Str::upper(trim($data['first_name'])),
            'middle_name' => Str::upper(trim((string) $data['middle_name'])) ?: null,
            'nickname' => Str::upper($data['nickname']),
            'address' => Str::upper(trim($data['address'])),
            'mobile_no' => MotorsportApplication::formatMobile($data['mobile_no']),
            'email' => Str::lower(trim($data['email'])),
            'birthdate' => $data['birthdate'],
            'birthplace' => Str::upper(trim($data['birthplace'])),
            'discipline_type_id' => $discipline->discipline_type_id,
            'discipline_name' => $discipline->name,
            'discipline_category' => $discipline->category,
            'prize_amount' => $discipline->prize_amount,
            'round' => $this->event->roundLabel(),
            'submitted_ip' => request()->ip(),
            'declarations_accepted_at' => now(),
        ]);

        return $this->redirectRoute('events.verify', $this->event->qr_token);
    }

    public function latestBirthdate(): string
    {
        return now()->subYears(self::MIN_AGE)->toDateString();
    }

    public function render()
    {
        return view('livewire.event-application', [
            'disciplines' => $this->event->offeredDisciplines()->get(),
            'registration' => $this->event->registrationState(),
        ])->title($this->event->title.' · AAP Motorsports');
    }
}
