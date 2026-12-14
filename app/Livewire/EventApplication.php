<?php

namespace App\Livewire;

use App\Models\MotorsportApplication;
use App\Models\MotorsportEvent;
use Carbon\Carbon;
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

    public string $round = '';

    public string $race_date = '';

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

        $openDays = $this->selectableRaceDates();
        if (count($openDays) === 1) {
            $this->race_date = $openDays[0];
        }
    }

    /** Race days can't be in the past or before the event starts. */
    public function firstRaceDay(): string
    {
        return max(today()->toDateString(), $this->event->starts_at->toDateString());
    }

    /** @return array<int, string> the window's days that can still be chosen, as Y-m-d */
    public function selectableRaceDates(): array
    {
        $dates = [];
        $first = $this->firstRaceDay();
        $end = $this->event->ends_at->toDateString();

        for ($day = Carbon::parse($first); $day->toDateString() <= $end; $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        return $dates;
    }

    /**
     * The race-date picker, grouped by month so the year is always shown. Days that have passed are
     * left out to keep the form short. Up to a week left is shown as day chips; longer as a month
     * calendar (weeks start on Sunday) that begins at the current week.
     *
     * @return array{layout: 'chips'|'calendar', startMonth: int, months: array<int, array{label: string, cells: array<int, ?array{date: string, day: string, weekday: string, inWindow: bool, selectable: bool}>}>}
     */
    public function raceCalendar(): array
    {
        $from = Carbon::parse($this->firstRaceDay())->startOfDay();
        $end = $this->event->ends_at->copy()->startOfDay();
        $layout = $from->diffInDays($end) < 7 ? 'chips' : 'calendar';

        $months = [];
        for ($month = $from->copy()->startOfMonth(); $month->lte($end); $month->addMonth()) {
            $firstDay = $month->copy();
            if ($month->isSameMonth($from)) {
                $firstDay = $layout === 'calendar' ? $from->copy()->startOfWeek(Carbon::SUNDAY)->max($month) : $from->copy();
            }

            $cells = $layout === 'calendar' ? array_fill(0, $firstDay->dayOfWeek, null) : [];

            for ($day = $firstDay->copy(); $day->month === $month->month; $day->addDay()) {
                $inWindow = $day->betweenIncluded($from, $end);
                if ($layout === 'chips' && ! $inWindow) {
                    continue;
                }
                if ($day->lt($from)) {
                    $cells[] = null;

                    continue;
                }
                $cells[] = [
                    'date' => $day->toDateString(),
                    'day' => $day->format('j'),
                    'weekday' => $day->format('D'),
                    'inWindow' => $inWindow,
                    'selectable' => $inWindow,
                ];
            }

            $months[] = ['label' => $month->format('F Y'), 'cells' => $cells];
        }

        return ['layout' => $layout, 'startMonth' => 0, 'months' => $months];
    }

    /** What's still pickable, e.g. "Dec 04 – Dec 05, 2026". */
    public function remainingRaceWindow(): string
    {
        $from = Carbon::parse($this->firstRaceDay());
        $end = $this->event->ends_at;

        return $from->isSameDay($end) ? $end->format('M d, Y') : $from->format('M d').' – '.$end->format('M d, Y');
    }

    public function selectedRaceDateLabel(): ?string
    {
        return $this->race_date !== '' ? Carbon::parse($this->race_date)->format('l, F j, Y') : null;
    }

    protected function rules(): array
    {
        $raceDate = [
            'required', 'date',
            'after_or_equal:'.$this->firstRaceDay(),
            'before_or_equal:'.$this->event->ends_at->toDateString(),
        ];

        return [
            'id_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'nickname' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:300'],
            // Typed after a "+63" prefix (917 123 4567); 0917… and +63917… are accepted too.
            'mobile_no' => ['required', 'regex:/^(\+?63|0)?9\d{9}$/'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'birthdate' => ['required', 'date', 'before_or_equal:'.$this->latestBirthdate()],
            'birthplace' => ['required', 'string', 'max:150'],
            'discipline_type_id' => [
                'required', 'integer',
                Rule::in($this->event->offeredDisciplines()->pluck('motorsports_discipline_types.discipline_type_id')->all()),
            ],
            'round' => ['required', 'string', 'max:50'],
            'race_date' => $raceDate,
            'confirm_accuracy' => ['accepted'],
            'accept_no_refund' => ['accepted'],
        ];
    }

    protected function messages(): array
    {
        return [
            'id_photo.required' => 'Please upload a photo of your ID.',
            'id_photo.max' => 'The ID photo must be 5 MB or smaller.',
            'mobile_no.regex' => 'Enter a PH mobile number, e.g. 917 123 4567.',
            'birthdate.before_or_equal' => 'You must be at least '.self::MIN_AGE.' years old to apply.',
            'discipline_type_id.required' => 'Please choose a discipline.',
            'discipline_type_id.in' => 'That discipline is no longer available. Please choose another.',
            'race_date.after_or_equal' => 'Choose a race date within the event window, from today onward.',
            'race_date.before_or_equal' => 'Choose a race date within the event window, from today onward.',
            'confirm_accuracy.accepted' => 'Please confirm that your information is true, complete and accurate.',
            'accept_no_refund.accepted' => 'Please acknowledge the no-refund policy.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'id_photo' => 'ID photo',
            'nickname' => 'race nickname / callsign',
            'mobile_no' => 'mobile number',
            'discipline_type_id' => 'discipline',
            'race_date' => 'race date',
        ];
    }

    public function updatedIdPhoto(): void
    {
        $this->validateOnly('id_photo');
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

        $photoPath = $this->id_photo->storeAs(
            'motorsports/id-photos',
            Str::uuid().'.'.$this->id_photo->extension(),
            'local'
        );

        $application = MotorsportApplication::create([
            'event_id' => $this->event->event_id,
            'id_photo_path' => $photoPath,
            'last_name' => Str::upper(trim($data['last_name'])),
            'first_name' => Str::upper(trim($data['first_name'])),
            'middle_name' => Str::upper(trim((string) $data['middle_name'])) ?: null,
            'nickname' => Str::upper($data['nickname']),
            'address' => Str::upper(trim($data['address'])),
            'mobile_no' => '0'.substr($data['mobile_no'], -10),
            'email' => Str::lower(trim($data['email'])),
            'birthdate' => $data['birthdate'],
            'birthplace' => Str::upper(trim($data['birthplace'])),
            'discipline_type_id' => $discipline->discipline_type_id,
            'discipline_name' => $discipline->name,
            'discipline_category' => $discipline->category,
            'prize_amount' => $discipline->prize_amount,
            'round' => Str::upper(trim($data['round'])),
            'race_date' => $data['race_date'],
            'submitted_ip' => request()->ip(),
            'declarations_accepted_at' => now(),
        ]);

        // Only this browser may verify the mobile number on it.
        session()->push('ms_applications', (int) $application->application_id);

        return $this->redirectRoute('applications.verify', $application);
    }

    public function latestBirthdate(): string
    {
        return now()->subYears(self::MIN_AGE)->toDateString();
    }

    public function render()
    {
        return view('livewire.event-application', [
            'disciplines' => $this->event->offeredDisciplines()->get(),
            'raceCalendar' => $this->raceCalendar(),
            'validity' => $this->event->validity(),
        ])->title($this->event->title.' · AAP Motorsports');
    }
}
