<?php

namespace Tests\Feature;

use App\Livewire\VerifyMobile;
use App\Mail\DayLicenseIssued;
use App\Models\MotorsportApplication;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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

    private function application(bool $mine = true): MotorsportApplication
    {
        $eventId = DB::table('motorsports_events')->insertGetId([
            'title' => 'OTP Test '.Str::random(4), 'discipline_category' => 'event',
            'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(),
            'qr_token' => Str::random(40), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->eventIds[] = $eventId;
        $disciplineId = $this->disciplineIds[] = DB::table('motorsports_discipline_types')->insertGetId([
            'category' => 'event', 'name' => 'Drag '.Str::random(4), 'prize_amount' => 400, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $application = MotorsportApplication::create([
            'event_id' => $eventId, 'id_photo_path' => 'x.jpg', 'last_name' => 'Dela Cruz', 'first_name' => 'Juan',
            'address' => 'Makati', 'mobile_no' => '09171234567', 'email' => 'juan@example.com', 'birthdate' => '1995-05-20',
            'birthplace' => 'Manila', 'discipline_type_id' => $disciplineId, 'discipline_name' => 'Drag',
            'discipline_category' => 'event', 'prize_amount' => 400, 'round' => 'Round 1',
        ]);

        if ($mine) {
            session()->push('ms_applications', (int) $application->application_id);
        }

        return $application;
    }

    /** The code from the SMS the fake PromoTexter received. */
    private function sentCode(): string
    {
        preg_match('/\b(\d{6})\b/', (string) $this->sentText, $match);

        return $match[1];
    }

    public function test_opening_verify_sends_a_code_by_sms_and_stores_only_its_hash(): void
    {
        $application = $this->application();

        Livewire::test(VerifyMobile::class, ['application' => $application])
            ->assertSee('+63 917 ••• 4567')
            ->assertSee('Verify Mobile Number');

        Http::assertSent(fn ($request) => $request['to'] === '+639171234567');
        $stored = Cache::get('ms-otp:'.$application->application_id);
        $this->assertNotSame($this->sentCode(), $stored['hash']);
        $this->assertStringNotContainsString($this->sentCode(), json_encode($stored));
    }

    public function test_the_right_code_issues_the_day_license_and_emails_its_link_while_payment_is_off(): void
    {
        Mail::fake();
        config(['services.motorsports.payment_enabled' => false]);
        $application = $this->application();
        $page = Livewire::test(VerifyMobile::class, ['application' => $application]);

        $page->set('code', $this->sentCode())->call('verify');

        $licensed = $application->fresh();
        $this->assertSame(MotorsportApplication::STATUS_LICENSED, $licensed->status);
        $this->assertMatchesRegularExpression('/^\d{8}-0001$/', $licensed->license_no);
        $this->assertSame(40, strlen($licensed->license_token));
        $page->assertRedirect(route('licenses.show', $licensed->license_token));
        Mail::assertSent(DayLicenseIssued::class, fn (DayLicenseIssued $mail) => $mail->hasTo('juan@example.com')
            && $mail->application->is($licensed));
    }

    public function test_the_right_code_waits_for_payment_when_payment_is_on(): void
    {
        Mail::fake();
        config(['services.motorsports.payment_enabled' => true]);
        $application = $this->application();
        $page = Livewire::test(VerifyMobile::class, ['application' => $application]);

        $page->set('code', $this->sentCode())->call('verify')
            ->assertRedirect(route('applications.submitted', $application));

        $this->assertSame(MotorsportApplication::STATUS_OTP_VERIFIED, $application->fresh()->status);
        $this->assertNull($application->fresh()->license_no);
        Mail::assertNothingSent();
    }

    public function test_wrong_codes_count_down_and_five_cancel_the_code(): void
    {
        $application = $this->application();
        $page = Livewire::test(VerifyMobile::class, ['application' => $application]);
        $wrong = $this->sentCode() === '000000' ? '111111' : '000000';

        $page->set('code', $wrong)->call('verify')->assertSee('4 tries left');
        foreach (range(1, 4) as $_) {
            $page->set('code', $wrong)->call('verify');
        }
        $page->assertSee('Too many incorrect tries');

        $page->set('code', $this->sentCode())->call('verify')->assertSee('expired');
        $this->assertSame(MotorsportApplication::STATUS_PENDING_OTP, $application->fresh()->status);
    }

    public function test_an_expired_code_is_refused(): void
    {
        $application = $this->application();
        $page = Livewire::test(VerifyMobile::class, ['application' => $application]);
        $code = $this->sentCode();

        $this->travel(11)->minutes();
        $page->set('code', $code)->call('verify')->assertSee('This code has expired');
    }

    public function test_resend_waits_60_seconds(): void
    {
        $application = $this->application();
        $page = Livewire::test(VerifyMobile::class, ['application' => $application]);

        $page->call('resend')->assertSee('Please wait');
        Http::assertSentCount(1);

        $this->travel(61)->seconds();
        $page->call('resend')->assertHasNoErrors();
        Http::assertSentCount(2);
    }

    public function test_another_browser_cannot_verify_or_trigger_sms(): void
    {
        $application = $this->application(mine: false);

        Livewire::test(VerifyMobile::class, ['application' => $application])
            ->assertSee('Continue on the device you applied from')
            ->call('resend');

        Http::assertNothingSent();
    }

    public function test_changing_the_number_saves_it_and_sends_a_new_code(): void
    {
        $application = $this->application();
        $page = Livewire::test(VerifyMobile::class, ['application' => $application]);

        $page->call('startChangingNumber')->set('new_mobile_no', '918 765 4321')->call('changeNumber')->assertHasNoErrors();

        $this->assertSame('+639187654321', $application->fresh()->mobile_no);
        Http::assertSent(fn ($request) => $request['to'] === '+639187654321');
    }

    public function test_changing_to_the_same_number_in_another_format_is_refused(): void
    {
        $application = $this->application();
        $page = Livewire::test(VerifyMobile::class, ['application' => $application]);

        $page->call('startChangingNumber')->set('new_mobile_no', '+63 917 123 4567')->call('changeNumber')
            ->assertHasErrors('new_mobile_no');

        $this->assertSame('09171234567', $application->fresh()->mobile_no);
    }
}
