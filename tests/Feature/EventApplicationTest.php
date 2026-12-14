<?php

namespace Tests\Feature;

use App\Livewire\EventApplication;
use App\Models\MotorsportApplication;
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
        if (! Schema::hasTable('motorsports_applications')) {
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

    /** An event (running by default) offering the given disciplines. */
    private function event(array $attributes = [], array $disciplineIds = []): string
    {
        $token = Str::random(40);
        $eventId = DB::table('motorsports_events')->insertGetId($attributes + [
            'title' => 'Test Drag Fest '.Str::random(4),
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

    private function discipline(string $category, string $name, float $prize): int
    {
        return $this->disciplineIds[] = DB::table('motorsports_discipline_types')->insertGetId([
            'category' => $category,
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
            'round' => 'Round 3',
            'race_date' => now()->toDateString(),
            'confirm_accuracy' => true,
            'accept_no_refund' => true,
        ];
    }

    public function test_the_form_lists_only_the_event_s_own_disciplines(): void
    {
        $chosen = $this->discipline('event', 'Drag Race', 20000);
        $notChosen = $this->discipline('event', 'Drift', 10000);
        $international = $this->discipline('international', 'Drag Race', 50000);
        $token = $this->event([], [$chosen, $international]);

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSee('Race Details')
            ->assertSeeHtml('value="'.$chosen.'"')
            ->assertDontSeeHtml('value="'.$notChosen.'"')
            ->assertDontSeeHtml('value="'.$international.'"');

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $notChosen)
            ->call('submit')
            ->assertHasErrors(['discipline_type_id']);
    }

    public function test_the_header_shows_the_event_s_own_photo_or_the_default(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('motorsports/events/abc-123.jpg', 'x');
        $disciplineId = $this->discipline('event', 'Drag Race', 400);
        $withPhoto = $this->event(['header_image_path' => 'motorsports/events/abc-123.jpg'], [$disciplineId]);
        $photoMissing = $this->event(['header_image_path' => 'motorsports/events/never-arrived.jpg'], [$disciplineId]);
        $withoutPhoto = $this->event([], [$disciplineId]);

        $this->get("/events/{$withPhoto}")->assertOk()
            ->assertSee("--hero-image: url(&#039;".route('media', ['path' => 'motorsports/events/abc-123.jpg'])."&#039;)", false);
        $this->get("/events/{$photoMissing}")->assertOk()->assertDontSee('--hero-image', false);
        $this->get("/events/{$withoutPhoto}")->assertOk()->assertDontSee('--hero-image', false);
    }

    public function test_an_event_with_several_disciplines_asks_for_one_and_charges_its_fee(): void
    {
        $drag = $this->discipline('event', 'Drag Race', 400);
        $slalom = $this->discipline('event', 'Slalom', 500);
        $token = $this->event([], [$drag, $slalom]);

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSet('discipline_type_id', '')
            ->assertSee('Choose one. Joining another discipline? Submit a separate application.')
            ->assertSee('Choose a discipline')
            ->set('discipline_type_id', (string) $slalom)
            ->assertDontSee('Choose a discipline')
            ->assertSee('₱500.00');
    }

    public function test_an_expired_event_shows_the_closed_card_and_refuses_a_submit(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 20000);
        $token = $this->event(['starts_at' => now()->subDays(10), 'ends_at' => now()->subMinute()], [$disciplineId]);

        $this->get("/events/{$token}")->assertOk()->assertSee('Registration is Closed')->assertDontSee('Continue to Verify');

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('race_date', now()->subDays(2)->toDateString())
            ->call('submit')
            ->assertHasErrors(['form']);

        $this->assertSame(0, DB::table('motorsports_applications')->where('event_id', end($this->eventIds))->count());
    }

    public function test_an_upcoming_event_is_not_open_yet(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 20000);
        $startsAt = now()->addDay()->setTime(8, 0);
        $token = $this->event(['starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addHours(9)], [$disciplineId]);

        $this->get("/events/{$token}")->assertOk()
            ->assertSee('Gates open soon')
            ->assertSee($startsAt->format('M d, Y'))
            ->assertDontSee('Continue to Verify');
    }

    public function test_an_event_without_disciplines_is_not_open(): void
    {
        $token = $this->event();

        $this->get("/events/{$token}")->assertOk()
            ->assertSee('No race disciplines are available')
            ->assertDontSee('Continue to Verify');
    }

    public function test_the_event_opens_and_closes_at_the_exact_times_in_manila(): void
    {
        $this->assertSame('Asia/Manila', config('app.timezone'));

        $disciplineId = $this->discipline('event', 'Drag Race', 20000);
        $this->event(['starts_at' => '2026-12-05 08:00:00', 'ends_at' => '2026-12-05 17:00:00'], [$disciplineId]);
        $event = \App\Models\MotorsportEvent::findOrFail(end($this->eventIds));

        $this->travelTo('2026-12-05 07:59:00');
        $this->assertSame('upcoming', $event->validity());

        $this->travelTo('2026-12-05 12:00:00');
        $this->assertTrue($event->isOpen());

        $this->travelTo('2026-12-05 17:01:00');
        $this->assertSame('expired', $event->validity());
        $this->assertFalse($event->isOpen());
    }

    public function test_an_inactive_or_unknown_event_is_not_found(): void
    {
        $token = $this->event(['is_active' => false]);

        $this->get("/events/{$token}")->assertNotFound();
        $this->get('/events/'.Str::random(40))->assertNotFound();
    }

    public function test_a_valid_application_is_saved_encrypted_with_a_discipline_snapshot(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 20000);
        $token = $this->event([], [$disciplineId]);

        $component = $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('last_name', ' dela peña ')
            ->set('email', 'Juan@Example.com');
        $component->call('submit')->assertHasNoErrors();

        $application = MotorsportApplication::where('event_id', end($this->eventIds))->firstOrFail();
        $component->assertRedirect(route('applications.verify', $application));

        $raw = DB::table('motorsports_applications')->where('application_id', $application->application_id)->first();

        $this->assertSame('JUAN', $application->first_name);
        $this->assertNotSame('JUAN', $raw->first_name);
        $this->assertSame('DELA PEÑA', $application->last_name);
        $this->assertSame('SANTOS', $application->middle_name);
        $this->assertSame('JUN', $application->nickname);
        $this->assertSame('123 RIZAL ST., BRGY. SAN ANTONIO, MAKATI CITY', $application->address);
        $this->assertSame('MANILA', $application->birthplace);
        $this->assertSame('ROUND 3', $application->round);
        $this->assertSame('09171234567', $application->mobile_no);
        $this->assertSame('juan@example.com', $application->email);
        $this->assertSame('20000.00', (string) $application->prize_amount);
        $this->assertSame('event', $application->discipline_category);
        $this->assertSame(MotorsportApplication::STATUS_PENDING_OTP, $application->status);
        $this->assertNotNull($application->declarations_accepted_at);
        $this->assertMatchesRegularExpression('/^MS-\d{6}-[A-Z0-9]{6}$/', $application->reference_no);
        Storage::disk('local')->assertExists($application->id_photo_path);

        // Still pending OTP in the browser that applied: the received page sends it on to verify.
        $this->get(route('applications.submitted', $application))->assertRedirect(route('applications.verify', $application));
    }

    public function test_the_race_nickname_is_required(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('nickname', '   ')
            ->call('submit')
            ->assertHasErrors(['nickname' => 'required']);

        $this->assertFalse(MotorsportApplication::where('event_id', end($this->eventIds))->exists());
    }

    public function test_both_declarations_must_be_accepted(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('confirm_accuracy', false)
            ->set('accept_no_refund', false)
            ->call('submit')
            ->assertHasErrors(['confirm_accuracy' => 'accepted', 'accept_no_refund' => 'accepted']);

        $this->assertFalse(MotorsportApplication::where('event_id', end($this->eventIds))->exists());
    }

    public function test_a_mobile_number_typed_after_the_plus_63_prefix_is_saved_as_09(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 400);
        $token = $this->event([], [$disciplineId]);

        Livewire::test(EventApplication::class, ['token' => $token])
            ->assertSet('discipline_type_id', $disciplineId)
            ->assertSee('Continue to Verify')
            ->assertSee('₱400.00');

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('mobile_no', '917 123 4567')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('09171234567', MotorsportApplication::where('event_id', end($this->eventIds))->firstOrFail()->mobile_no);
    }

    public function test_the_race_date_offers_the_event_days_and_refuses_a_past_one(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 400);
        $token = $this->event(['starts_at' => now()->subDay()->startOfDay(), 'ends_at' => now()->addDay()->setTime(23, 59)], [$disciplineId]);

        $page = Livewire::test(EventApplication::class, ['token' => $token]);
        $calendar = $page->instance()->raceCalendar();
        $days = collect($calendar['months'])->pluck('cells')->flatten(1)->values();

        $this->assertSame('chips', $calendar['layout']);
        $this->assertSame(now()->format('F Y'), $calendar['months'][0]['label']);
        $this->assertSame([now()->toDateString(), now()->addDay()->toDateString()], $days->pluck('date')->all());
        $this->assertTrue($days->every('selectable'));
        $page->assertSeeHtml('value="'.now()->addDay()->toDateString().'"')
            ->assertDontSeeHtml('value="'.now()->subDay()->toDateString().'"');

        $page->set('race_date', now()->addDay()->toDateString())
            ->assertSee('Selected: '.now()->addDay()->format('l, F j, Y'));

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('race_date', now()->subDay()->toDateString())
            ->call('submit')
            ->assertHasErrors(['race_date']);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('race_date', now()->addDay()->toDateString())
            ->call('submit')
            ->assertHasNoErrors();
    }

    public function test_a_long_event_window_uses_a_month_calendar_opening_on_today(): void
    {
        $disciplineId = $this->discipline('event', 'Drag Race', 400);
        $token = $this->event(['starts_at' => now()->subDays(5), 'ends_at' => now()->addDays(20)], [$disciplineId]);

        $calendar = Livewire::test(EventApplication::class, ['token' => $token])->instance()->raceCalendar();

        $days = collect($calendar['months'])->pluck('cells')->flatten(1)->filter();

        $this->assertSame('calendar', $calendar['layout']);
        $this->assertSame(0, $calendar['startMonth']);
        $this->assertSame(now()->format('F Y'), $calendar['months'][0]['label']);
        $this->assertSame(now()->addDays(20)->format('F Y'), end($calendar['months'])['label']);
        $this->assertSame(now()->toDateString(), $days->first()['date']);
        $leadingBlanks = collect($calendar['months'][0]['cells'])->takeWhile(fn ($cell) => $cell === null)->count();
        $this->assertLessThan(7, $leadingBlanks);
    }

    public function test_a_race_date_outside_the_event_range_is_rejected(): void
    {
        $disciplineId = $this->discipline('event', 'Autocross', 15000);
        $token = $this->event(['starts_at' => now()->subDay(), 'ends_at' => now()->addDays(5)], [$disciplineId]);

        $this->fill(Livewire::test(EventApplication::class, ['token' => $token]), $disciplineId)
            ->set('race_date', now()->addDays(30)->toDateString())
            ->call('submit')
            ->assertHasErrors(['race_date']);
    }
}
