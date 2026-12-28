<?php

namespace Tests\Feature;

use App\Livewire\EventApplication;
use App\Models\MotorsportApplication;
use App\Models\MotorsportEvent;
use App\Services\ApplicationDraft;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

// Runs against the Central DB shared with Mobility X, so it only runs on a *_test database
// that already has the motorsports tables, and it deletes every row it creates.
class EventApplicationTest extends TestCase
{
    private array $eventIds = [];

    private array $disciplineIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! str_ends_with((string) config('database.connections.'.config('database.default').'.database'), '_test')) {
            $this->markTestSkipped('Requires DB_DATABASE ending in _test.');
        }
        if (! config('central.crypto.shared.key') || ! config('central.crypto.shared.iv')) {
            $this->markTestSkipped('Requires CENTRAL_ENCRYPTION_KEY / CENTRAL_ENCRYPTION_IV.');
        }
        if (! Schema::hasColumn('motorsports_events', 'registration_opens_at')) {
            $this->markTestSkipped('Run the motorsports Central migrations from Mobility X first.');
        }

        Storage::fake('local');
        RateLimiter::clear('motorsports-apply:127.0.0.1');
    }

    protected function tearDown(): void
    {
        if ($this->eventIds) {
            DB::table('motorsports_applications')->whereIn('event_id', $this->eventIds)->delete();
            DB::table('motorsports_event_disciplines')->whereIn('event_id', $this->eventIds)->delete();
            DB::table('motorsports_events')->whereIn('event_id', $this->eventIds)->delete();
        }
        if ($this->disciplineIds) {
            DB::table('motorsports_discipline_types')->whereIn('discipline_type_id', $this->disciplineIds)->delete();
        }

        parent::tearDown();
    }

    /** An event (open for registration by default) offering the given disciplines. */
    private function event(array $attributes = [], array $disciplineIds = []): string
    {
        $token = Str::random(40);
        $eventId = DB::table('motorsports_events')->insertGetId($attributes + [
            'title' => 'Test Drag Fest '.Str::random(4),
            'round' => 3,
            'discipline_category' => 'event',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(8),
            'qr_token' => $token,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->eventIds[] = $eventId;

        foreach ($disciplineIds as $disciplineId) {
            DB::table('motorsports_event_disciplines')->insert([
                'event_id' => $eventId, 'discipline_type_id' => $disciplineId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $token;
    }

    private function fill($component, int $disciplineId)
    {
        foreach ($this->validForm($disciplineId) as $field => $value) {
            $component->set($field, $value);
        }

        return $component;
    }

    private function discipline(string $name, float $prize): int
    {
        return $this->disciplineIds[] = DB::table('motorsports_discipline_types')->insertGetId([
            'category' => 'event',
            'name' => $name.' '.Str::random(4),
            'prize_amount' => $prize,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function validForm(int $disciplineId): array
    {
        return [
            'id_photo' => UploadedFile::fake()->image('id.jpg', 600, 400),
            'last_name' => 'Dela Cruz',
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'nickname' => 'Jun',
            'address' => '123 Rizal St., Brgy. San Antonio, Makati City',
            'mobile_no' => '+639171234567',
            'email' => 'Juan@Example.com',
            'birthdate' => '1995-05-20',
            'birthplace' => 'Manila',
            'discipline_type_id' => $disciplineId,
            'confirm_accuracy' => true,
            'accept_no_refund' => true,
        ];
    }

    /** Attributes of an application filed straight to the model, for the reference number tests. */
    private function applicationAttributes(): array
    {
        if (! $this->eventIds) {
            $this->event();
        }

        return [
            'event_id' => end($this->eventIds), 'id_photo_path' => 'x.jpg', 'last_name' => 'Reyes', 'first_name' => 'Maria',
            'address' => 'Makati', 'mobile_no' => '09171234567', 'email' => 'maria@example.com', 'birthdate' => '1996-02-10',
            'birthplace' => 'Manila', 'discipline_type_id' => 1, 'discipline_name' => 'Slalom', 'discipline_category' => 'event',
            'prize_amount' => 500,
        ];
    }

    public function test_the_form_lists_only_the_event_s_own_disciplines(): void
    {
        $chosen = $this->discipline('Drag Race', 20000);
        $notChosen = $this->discipline('Drift', 10000);
        $token = $this->event([], [$chosen]);

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSeeHtml('value="'.$chosen.'"')
            ->assertDontSeeHtml('value="'.$notChosen.'"');

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $notChosen)
            ->call('submit')
            ->assertHasErrors(['discipline_type_id']);
    }

    public function test_the_header_shows_the_event_title_and_its_date_on_the_default_photo(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([
            'title' => 'Manila Drag Fest',
            'header_image_path' => 'motorsports/events/abc-123.jpg',
            'ends_at' => now()->addDay(),
        ], [$disciplineId]);
        $event = MotorsportEvent::findOrFail(end($this->eventIds));

        $this->get("/events/{$token}")->assertOk()
            ->assertSee('Day License')
            ->assertDontSee('Race Day Pass')
            ->assertSee('text-brand-yellow break-words">Manila Drag Fest</h1>', false)
            ->assertDontSee('Day License Registration')
            ->assertSee('Event Date')
            ->assertSee($event->eventDateLabel())
            ->assertDontSee('Event Window')
            ->assertDontSee('Open for Applications')
            ->assertSee("--hero-image: url('".asset('images/motorsports-hero.jpg')."')", false)
            ->assertDontSee('abc-123.jpg');
    }

    public function test_race_details_show_the_round_and_event_date_from_the_cms(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event(['round' => 4], [$disciplineId]);
        $event = MotorsportEvent::findOrFail(end($this->eventIds));

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSee('Race Details')
            ->assertDontSee('Race Details &amp; Category', false)
            ->assertSee('Round 4')
            ->assertSee($event->eventDateLabel())
            ->assertDontSeeHtml('id="round"')
            ->assertDontSeeHtml('race_date');
    }

    public function test_the_official_photo_asks_for_any_decent_photo(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('id_photo', null)
            ->assertSee('Official Photo')
            ->assertSee('Any decent photo with clear background')
            ->assertDontSee('Government ID')
            ->assertDontSee('driver&#039;s license', false)
            ->call('submit')
            ->assertHasErrors(['id_photo' => 'required'])
            ->assertSee('Please upload a decent photo of yourself with a clear background.');
    }

    public function test_an_event_with_several_disciplines_asks_for_one_and_charges_its_fee(): void
    {
        $drag = $this->discipline('Drag Race', 400);
        $slalom = $this->discipline('Slalom', 500);
        $token = $this->event([], [$drag, $slalom]);

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSet('discipline_type_id', '')
            ->assertSee('Choose one. Joining another discipline? Submit a separate application.')
            ->assertSee('Choose a discipline')
            ->set('discipline_type_id', (string) $slalom)
            ->assertDontSee('Choose a discipline')
            ->assertSee('₱500.00');
    }

    public function test_registration_is_closed_after_the_event_ends(): void
    {
        $disciplineId = $this->discipline('Drag Race', 20000);
        $token = $this->event(['starts_at' => now()->subDays(10), 'ends_at' => now()->subMinute()], [$disciplineId]);

        $this->get("/events/{$token}")->assertOk()->assertSee('Registration is Closed')->assertDontSee('Continue to Verify');

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->call('submit')
            ->assertHasErrors(['form']);

        $this->assertSame(0, DB::table('motorsports_applications')->where('event_id', end($this->eventIds))->count());
    }

    public function test_registration_waits_for_its_opening_date(): void
    {
        $disciplineId = $this->discipline('Drag Race', 20000);
        $opensOn = now()->addDays(3)->startOfDay();
        $token = $this->event([
            'registration_opens_at' => $opensOn->toDateString(),
            'starts_at' => now()->addDays(10)->setTime(8, 0),
            'ends_at' => now()->addDays(11)->setTime(17, 0),
        ], [$disciplineId]);

        $this->get("/events/{$token}")->assertOk()
            ->assertSee('Gates open soon')
            ->assertSee('Opens '.$opensOn->format('M d, Y'))
            ->assertDontSee('Continue to Verify');

        $this->travelTo($opensOn);
        $this->get("/events/{$token}")->assertOk()->assertSee('Continue to Verify');
        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->call('submit')
            ->assertHasNoErrors();
    }

    public function test_without_an_opening_date_registration_opens_when_the_event_starts(): void
    {
        $disciplineId = $this->discipline('Drag Race', 20000);
        $startsAt = now()->addDay()->setTime(8, 0);
        $token = $this->event(['starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addHours(9)], [$disciplineId]);

        $this->get("/events/{$token}")->assertOk()
            ->assertSee('Gates open soon')
            ->assertSee('Opens '.$startsAt->format('M d, Y'))
            ->assertDontSee('Continue to Verify');
    }

    public function test_an_event_without_disciplines_is_not_open(): void
    {
        $token = $this->event();

        $this->get("/events/{$token}")->assertOk()
            ->assertSee('No race disciplines are available')
            ->assertDontSee('Continue to Verify');
    }

    public function test_the_registration_window_runs_from_the_opening_date_to_the_event_end_in_manila(): void
    {
        $this->assertSame('Asia/Manila', config('app.timezone'));

        $disciplineId = $this->discipline('Drag Race', 20000);
        $this->event(['registration_opens_at' => '2026-12-01', 'starts_at' => '2026-12-05 08:00:00', 'ends_at' => '2026-12-05 17:00:00'], [$disciplineId]);
        $event = MotorsportEvent::findOrFail(end($this->eventIds));

        $this->travelTo('2026-11-30 23:59:00');
        $this->assertFalse($event->isOpen());

        $this->travelTo('2026-12-01 00:00:00');
        $this->assertTrue($event->isOpen());

        $this->travelTo('2026-12-05 17:00:00');
        $this->assertTrue($event->isOpen());

        $this->travelTo('2026-12-05 17:01:00');
        $this->assertFalse($event->isOpen());
    }

    public function test_an_inactive_or_unknown_event_is_not_found(): void
    {
        $token = $this->event(['is_active' => false]);

        $this->get("/events/{$token}")->assertNotFound();
        $this->get('/events/'.Str::random(40))->assertNotFound();
    }

    public function test_next_keeps_the_application_as_an_encrypted_draft_and_saves_no_row(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('events.verify', $token));

        $this->assertFalse(MotorsportApplication::where('event_id', end($this->eventIds))->exists());
        $draft = ApplicationDraft::for($token);
        $this->assertStringStartsWith(ApplicationDraft::PENDING_DIR.'/', $draft['photo_path']);
        Storage::disk('local')->assertExists($draft['photo_path']);
        $this->assertSame('JUAN', $draft['attributes']['first_name']);
        $this->assertStringNotContainsString('JUAN', (string) session('ms_draft'));
    }

    public function test_next_again_replaces_the_draft_and_its_pending_photo(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)->call('submit');
        $first = ApplicationDraft::for($token);
        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('first_name', 'pedro')
            ->call('submit');
        $second = ApplicationDraft::for($token);

        $this->assertNotSame($first['id'], $second['id']);
        $this->assertSame('PEDRO', $second['attributes']['first_name']);
        Storage::disk('local')->assertMissing($first['photo_path']);
        Storage::disk('local')->assertExists($second['photo_path']);
        $this->assertFalse(MotorsportApplication::where('event_id', end($this->eventIds))->exists());
    }

    public function test_the_form_explains_when_the_draft_expired(): void
    {
        $token = $this->event([], [$this->discipline('Drag Race', 400)]);

        session()->flash('ms_draft_expired', true);

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSee('Your session expired before the mobile number was verified');
    }

    public function test_a_completed_draft_is_saved_encrypted_with_the_event_s_round(): void
    {
        $disciplineId = $this->discipline('Drag Race', 20000);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('last_name', ' dela peña ')
            ->set('email', 'Juan@Example.com')
            ->call('submit')
            ->assertHasNoErrors();

        $application = ApplicationDraft::complete(ApplicationDraft::for($token))->fresh();

        $raw = DB::table('motorsports_applications')->where('application_id', $application->application_id)->first();

        $this->assertSame('JUAN', $application->first_name);
        $this->assertNotSame('JUAN', $raw->first_name);
        $this->assertSame('DELA PEÑA', $application->last_name);
        $this->assertSame('SANTOS', $application->middle_name);
        $this->assertSame('JUN', $application->nickname);
        $this->assertSame('123 RIZAL ST., BRGY. SAN ANTONIO, MAKATI CITY', $application->address);
        $this->assertSame('MANILA', $application->birthplace);
        $this->assertSame('Round 3', $application->round);
        $this->assertNull($raw->race_date);
        $this->assertSame('+639171234567', $application->mobile_no);
        $this->assertSame('juan@example.com', $application->email);
        $this->assertSame('20000.00', (string) $application->prize_amount);
        $this->assertSame('event', $application->discipline_category);
        $this->assertSame(MotorsportApplication::STATUS_OTP_VERIFIED, $application->status);
        $this->assertNotNull($application->declarations_accepted_at);
        $this->assertMatchesRegularExpression('/^MS'.now()->format('ymd').'\d{6}$/', $application->reference_no);
        $this->assertStringStartsNotWith(ApplicationDraft::PENDING_DIR, $application->id_photo_path);
        Storage::disk('local')->assertExists($application->id_photo_path);
    }

    public function test_an_old_pending_application_link_goes_back_to_the_event_form(): void
    {
        $token = $this->event();
        $pending = MotorsportApplication::createWithReferenceNo(['event_id' => end($this->eventIds)] + $this->applicationAttributes());

        $this->get(route('applications.verify', $pending))->assertRedirect(route('events.apply', $token));
    }

    public function test_an_event_without_a_round_saves_no_round(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event(['round' => null], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertNull(ApplicationDraft::for($token)['attributes']['round']);
    }

    public function test_reference_numbers_run_on_across_days_and_skip_old_style_numbers(): void
    {
        $this->travelTo('2026-12-28 09:00');
        $first = MotorsportApplication::createWithReferenceNo($this->applicationAttributes());

        (new MotorsportApplication($this->applicationAttributes()))
            ->forceFill(['reference_no' => 'MS-261228-'.Str::upper(Str::random(6))])
            ->save();

        $this->travelTo('2026-12-29 09:00');
        $next = MotorsportApplication::createWithReferenceNo($this->applicationAttributes());

        $this->assertMatchesRegularExpression('/^MS261228\d{6}$/', $first->reference_no);
        $this->assertMatchesRegularExpression('/^MS261229\d{6}$/', $next->reference_no);
        $this->assertSame((int) substr($first->reference_no, 8) + 1, (int) substr($next->reference_no, 8));
    }

    public function test_a_reference_number_taken_at_the_same_moment_is_retried_with_the_next(): void
    {
        $attributes = $this->applicationAttributes();
        $taken = MotorsportApplication::nextReferenceNo();

        // Another applicant files with the same number just before this insert lands.
        MotorsportApplication::creating(function (MotorsportApplication $application) use ($attributes, $taken) {
            if ($application->reference_no === $taken && ! MotorsportApplication::where('reference_no', $taken)->exists()) {
                MotorsportApplication::withoutEvents(fn () => (new MotorsportApplication($attributes))
                    ->forceFill(['reference_no' => $taken, 'status' => MotorsportApplication::STATUS_PENDING_OTP])
                    ->save());
            }
        });

        $next = MotorsportApplication::createWithReferenceNo($attributes);

        $this->assertSame((int) substr($taken, 8) + 1, (int) substr($next->reference_no, 8));
    }

    public function test_the_race_nickname_is_required(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('nickname', '   ')
            ->call('submit')
            ->assertHasErrors(['nickname' => 'required']);

        $this->assertFalse(MotorsportApplication::where('event_id', end($this->eventIds))->exists());
    }

    public function test_both_declarations_must_be_accepted(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('confirm_accuracy', false)
            ->set('accept_no_refund', false)
            ->call('submit')
            ->assertHasErrors(['confirm_accuracy' => 'accepted', 'accept_no_refund' => 'accepted']);

        $this->assertFalse(MotorsportApplication::where('event_id', end($this->eventIds))->exists());
    }

    public function test_a_mobile_number_typed_after_the_plus_63_prefix_is_saved_with_plus_63(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSet('discipline_type_id', $disciplineId)
            ->assertSee('Continue to Verify')
            ->assertSee('₱400.00');

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('mobile_no', '917 123 4567')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('+639171234567', ApplicationDraft::for($token)['attributes']['mobile_no']);
    }

    public function test_a_mobile_number_that_is_not_10_digits_after_plus_63_is_rejected(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        foreach (['9171234567890', '917123456', '8171234567', '+6391712345678'] as $mobile) {
            $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
                ->set('mobile_no', $mobile)
                ->call('submit')
                ->assertHasErrors(['mobile_no' => 'regex']);
        }

        $this->assertFalse(MotorsportApplication::where('event_id', end($this->eventIds))->exists());
    }

    public function test_fixing_the_mobile_number_clears_its_error_before_submitting_again(): void
    {
        $disciplineId = $this->discipline('Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('mobile_no', '0951233215')
            ->assertHasErrors(['mobile_no' => 'regex'])
            ->set('mobile_no', '9512332151')
            ->assertHasNoErrors('mobile_no')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('+639512332151', ApplicationDraft::for($token)['attributes']['mobile_no']);
    }
}
