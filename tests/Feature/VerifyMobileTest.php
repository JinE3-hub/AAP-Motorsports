<?php

namespace Tests\Feature;

use App\Livewire\VerifyMobile;
use App\Mail\DayLicenseIssued;
use App\Models\MotorsportApplication;
use App\Models\MotorsportEvent;
use App\Services\ApplicationDraft;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

// Same guards as EventApplicationTest: runs only on a *_test Central DB that has the motorsports tables.
class VerifyMobileTest extends TestCase
{
    private array $eventIds = [];

    private array $disciplineIds = [];

    private ?string $sentText = null;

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

        config(['services.promotexter.enabled' => true, 'services.promotexter.api_key' => 'k', 'services.promotexter.api_secret' => 's']);
        Http::fake(['api.promotexter.com/*' => function ($request) {
            $this->sentText = $request['text'];

            return Http::response(['status' => 'ok', 'data' => ['id' => 'msg-1']]);
        }]);
        Storage::fake('local');
        Mail::fake();
        Cache::flush();
        RateLimiter::clear('ms-otp-send:ip:127.0.0.1');
    }

    protected function tearDown(): void
    {
        if ($this->eventIds) {
            DB::table('motorsports_applications')->whereIn('event_id', $this->eventIds)->delete();
            DB::table('motorsports_events')->whereIn('event_id', $this->eventIds)->delete();
        }
        if ($this->disciplineIds) {
            DB::table('motorsports_discipline_types')->whereIn('discipline_type_id', $this->disciplineIds)->delete();
        }

        parent::tearDown();
    }

    private function event(): MotorsportEvent
    {
        $eventId = $this->eventIds[] = DB::table('motorsports_events')->insertGetId([
            'title' => 'OTP Test '.Str::random(4), 'discipline_category' => 'event',
            'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(),
            'qr_token' => Str::random(40), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return MotorsportEvent::findOrFail($eventId);
    }

    /** What clicking Next leaves behind: a session draft and a pending photo, no application row. */
    private function draft(?MotorsportEvent $event = null): MotorsportEvent
    {
        $event ??= $this->event();
        $disciplineId = $this->disciplineIds[] = DB::table('motorsports_discipline_types')->insertGetId([
            'category' => 'event', 'name' => 'Drag '.Str::random(4), 'prize_amount' => 400, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        ApplicationDraft::start($event, UploadedFile::fake()->image('me.jpg'), [
            'event_id' => $event->event_id, 'last_name' => 'DELA CRUZ', 'first_name' => 'JUAN', 'nickname' => 'JDC',
            'address' => 'MAKATI', 'mobile_no' => '+639171234567', 'email' => 'juan@example.com', 'birthdate' => '1995-05-20',
            'birthplace' => 'MANILA', 'discipline_type_id' => $disciplineId, 'discipline_name' => 'Drag',
            'discipline_category' => 'event', 'prize_amount' => 400, 'round' => 'Round 1',
            'submitted_ip' => '127.0.0.1', 'declarations_accepted_at' => now(),
        ]);

        return $event;
    }

    private function draftId(MotorsportEvent $event): string
    {
        return ApplicationDraft::for($event->qr_token)['id'];
    }

    private function saved(MotorsportEvent $event)
    {
        return MotorsportApplication::where('event_id', $event->event_id)->get();
    }

    /** The code from the SMS the fake PromoTexter received. */
    private function sentCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) $this->sentText, $match);

        return $match[1];
    }

    public function test_opening_verify_sends_a_code_by_sms_and_stores_only_its_hash(): void
    {
        $event = $this->draft();

        Livewire::test(VerifyMobile::class, ['token' => $event->qr_token])
            ->assertSee('+63 917 ••• 4567')
            ->assertSee('Verify Mobile Number')
            ->assertDontSee('Reference no.');

        Http::assertSent(fn ($request) => $request['to'] === '+639171234567');
        $stored = Cache::get('ms-otp:'.$this->draftId($event));
        $this->assertNotSame($this->sentCode(), $stored['hash']);
        $this->assertStringNotContainsString($this->sentCode(), json_encode($stored));
        $this->assertCount(0, $this->saved($event));
    }

    public function test_the_right_code_saves_the_application_then_issues_the_day_license(): void
    {
        config(['services.motorsports.payment_enabled' => false]);
        $event = $this->draft();
        $pendingPhoto = ApplicationDraft::for($event->qr_token)['photo_path'];
        $page = Livewire::test(VerifyMobile::class, ['token' => $event->qr_token]);

        $page->set('code', $this->sentCode())->call('verify');

        $this->assertCount(1, $this->saved($event));
        $licensed = $this->saved($event)->first();
        $this->assertSame(MotorsportApplication::STATUS_LICENSED, $licensed->status);
        $this->assertMatchesRegularExpression('/^MS\d{12}$/', $licensed->reference_no);
        $this->assertMatchesRegularExpression('/^\d{8}-0001$/', $licensed->license_no);
        $this->assertSame('JUAN', $licensed->first_name);
        $this->assertSame('motorsports/id-photos/'.basename($pendingPhoto), $licensed->id_photo_path);
        Storage::disk('local')->assertExists($licensed->id_photo_path);
        Storage::disk('local')->assertMissing($pendingPhoto);
        $this->assertNull(ApplicationDraft::for($event->qr_token));
        $page->assertRedirect(route('licenses.show', $licensed->license_token));
        Mail::assertSent(DayLicenseIssued::class, fn (DayLicenseIssued $mail) => $mail->hasTo('juan@example.com')
            && $mail->application->is($licensed));
    }

    public function test_the_right_code_saves_and_waits_for_payment_when_payment_is_on(): void
    {
        config(['services.motorsports.payment_enabled' => true]);
        $event = $this->draft();
        $page = Livewire::test(VerifyMobile::class, ['token' => $event->qr_token]);

        $page->set('code', $this->sentCode())->call('verify');

        $application = $this->saved($event)->sole();
        $page->assertRedirect(route('applications.submitted', $application));
        $this->assertSame(MotorsportApplication::STATUS_OTP_VERIFIED, $application->status);
        $this->assertNull($application->license_no);
        Mail::assertNothingSent();
    }

    public function test_wrong_codes_count_down_cancel_the_code_and_save_nothing(): void
    {
        $event = $this->draft();
        $page = Livewire::test(VerifyMobile::class, ['token' => $event->qr_token]);
        $wrong = $this->sentCode() === '000000' ? '111111' : '000000';

        $page->set('code', $wrong)->call('verify')->assertSee('4 tries left');
        foreach (range(1, 4) as $_) {
            $page->set('code', $wrong)->call('verify');
        }
        $page->assertSee('Too many incorrect tries');

        $page->set('code', $this->sentCode())->call('verify')->assertSee('expired');
        $this->assertCount(0, $this->saved($event));
    }

    public function test_an_expired_code_is_refused_and_saves_nothing(): void
    {
        $event = $this->draft();
        $page = Livewire::test(VerifyMobile::class, ['token' => $event->qr_token]);
        $code = $this->sentCode();

        $this->travel(11)->minutes();
        $page->set('code', $code)->call('verify')->assertSee('This code has expired');
        $this->assertCount(0, $this->saved($event));
    }

    public function test_resend_waits_60_seconds(): void
    {
        $event = $this->draft();
        $page = Livewire::test(VerifyMobile::class, ['token' => $event->qr_token]);

        $page->call('resend')->assertSee('Please wait');
        Http::assertSentCount(1);

        $this->travel(61)->seconds();
        $page->call('resend')->assertHasNoErrors();
        Http::assertSentCount(2);
    }

    public function test_without_a_draft_it_goes_back_to_the_form_and_sends_no_sms(): void
    {
        $event = $this->event();

        Livewire::test(VerifyMobile::class, ['token' => $event->qr_token])
            ->assertRedirect(route('events.apply', $event->qr_token));

        Http::assertNothingSent();
        $this->assertTrue(session('ms_draft_expired'));
    }

    public function test_a_draft_for_another_event_does_not_count(): void
    {
        $this->draft();
        $other = $this->event();

        Livewire::test(VerifyMobile::class, ['token' => $other->qr_token])
            ->assertRedirect(route('events.apply', $other->qr_token));
    }

    public function test_changing_the_number_updates_the_draft_and_sends_a_new_code(): void
    {
        $event = $this->draft();
        $page = Livewire::test(VerifyMobile::class, ['token' => $event->qr_token]);

        $page->call('startChangingNumber')->set('new_mobile_no', '918 765 4321')->call('changeNumber')->assertHasNoErrors();

        $this->assertSame('+639187654321', ApplicationDraft::for($event->qr_token)['attributes']['mobile_no']);
        Http::assertSent(fn ($request) => $request['to'] === '+639187654321');
        $this->assertCount(0, $this->saved($event));
    }

    public function test_changing_to_the_same_number_in_another_format_is_refused(): void
    {
        $event = $this->draft();
        $page = Livewire::test(VerifyMobile::class, ['token' => $event->qr_token]);

        $page->call('startChangingNumber')->set('new_mobile_no', '+63 917 123 4567')->call('changeNumber')
            ->assertHasErrors('new_mobile_no');

        $this->assertSame('+639171234567', ApplicationDraft::for($event->qr_token)['attributes']['mobile_no']);
    }

    public function test_the_same_person_can_register_twice_and_gets_two_licenses(): void
    {
        config(['services.motorsports.payment_enabled' => false]);
        $event = $this->draft();
        Livewire::test(VerifyMobile::class, ['token' => $event->qr_token])->set('code', $this->sentCode())->call('verify');

        $this->travel(2)->minutes();
        $this->draft($event);
        Livewire::test(VerifyMobile::class, ['token' => $event->qr_token])->set('code', $this->sentCode())->call('verify');

        $licenses = $this->saved($event);
        $this->assertCount(2, $licenses);
        $this->assertSame(['licensed', 'licensed'], $licenses->pluck('status')->all());
        $this->assertCount(2, $licenses->pluck('license_no')->unique());
    }
}
