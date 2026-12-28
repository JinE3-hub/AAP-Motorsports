<?php

namespace Tests\Feature;

use App\Mail\DayLicenseIssued;
use App\Models\MotorsportApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

// Same guards as VerifyMobileTest: runs only on a *_test Central DB that has the motorsports tables.
// Every license here is for Round 2, held Jan 23 – 24, 2027, and registered on Jan 10, 2027.
class LicenseTest extends TestCase
{
    private array $eventIds = [];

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
        config(['services.motorsports.payment_enabled' => false]);
        $this->travelTo('2027-01-10 10:00');
    }

    protected function tearDown(): void
    {
        if ($this->eventIds) {
            DB::table('motorsports_applications')->whereIn('event_id', $this->eventIds)->delete();
            DB::table('motorsports_events')->whereIn('event_id', $this->eventIds)->delete();
        }

        parent::tearDown();
    }

    private function event(): int
    {
        return $this->eventIds[] = DB::table('motorsports_events')->insertGetId([
            'title' => 'License Cup '.Str::random(4), 'round' => 2, 'discipline_category' => 'event',
            'registration_opens_at' => '2027-01-05', 'starts_at' => '2027-01-23 08:00:00', 'ends_at' => '2027-01-24 17:00:00',
            'qr_token' => Str::random(40), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function application(?int $eventId = null): MotorsportApplication
    {
        Storage::disk('local')->putFileAs('motorsports/id-photos', UploadedFile::fake()->image('id.jpg', 60, 60), 'racer.jpg');

        return MotorsportApplication::createWithReferenceNo([
            'event_id' => $eventId ?? $this->event(), 'id_photo_path' => 'motorsports/id-photos/racer.jpg',
            'last_name' => 'Reyes', 'first_name' => 'Maria', 'middle_name' => 'Luna', 'nickname' => 'Mae',
            'address' => 'Makati', 'mobile_no' => '09171234567', 'email' => 'maria@example.com', 'birthdate' => '1996-02-10',
            'birthplace' => 'Manila', 'discipline_type_id' => 1, 'discipline_name' => 'Slalom',
            'discipline_category' => 'event', 'prize_amount' => 500, 'round' => 'Round 2',
            'status' => MotorsportApplication::STATUS_OTP_VERIFIED,
        ]);
    }

    private function licensed(?int $eventId = null): MotorsportApplication
    {
        $application = $this->application($eventId);
        $application->issueLicense();

        return $application->fresh();
    }

    public function test_the_license_number_is_the_registration_date_and_a_series_for_the_event(): void
    {
        $this->assertSame('20270110-0001', $this->licensed()->license_no);
    }

    public function test_issuing_twice_keeps_the_first_license_number_and_link(): void
    {
        $application = $this->licensed();
        $first = [$application->license_no, $application->license_token];

        $application->issueLicense();
        MotorsportApplication::find($application->application_id)->issueLicense();

        $this->assertSame($first, [$application->fresh()->license_no, $application->fresh()->license_token]);
    }

    public function test_the_series_runs_on_across_days_for_one_event_and_restarts_for_the_next(): void
    {
        $eventId = $this->event();
        $this->application($eventId)->forceFill([
            'license_no' => '654321', 'license_token' => Str::random(40), 'status' => MotorsportApplication::STATUS_LICENSED,
        ])->save();

        $first = $this->licensed($eventId);
        $this->travelTo('2027-01-11 09:00');
        $second = $this->licensed($eventId);
        $otherEvent = $this->licensed();

        $this->assertSame('20270110-0001', $first->license_no);
        $this->assertSame('20270111-0002', $second->license_no);
        $this->assertSame('20270111-0001', $otherEvent->license_no);
    }

    public function test_the_series_continues_after_licenses_issued_with_slashes(): void
    {
        $eventId = $this->event();
        $this->application($eventId)->forceFill([
            'license_no' => '2027/01/09 - 0003', 'license_token' => Str::random(40), 'status' => MotorsportApplication::STATUS_LICENSED,
        ])->save();

        $this->assertSame('20270110-0004', $this->licensed($eventId)->license_no);
    }

    public function test_the_license_number_keeps_the_registration_date_when_issued_later(): void
    {
        $application = $this->application();
        $this->travelTo('2027-01-12 09:00');
        $application->issueLicense();

        $this->assertSame('20270110-0001', $application->fresh()->license_no);
    }

    public function test_the_backup_email_links_the_license_but_carries_no_private_details(): void
    {
        $application = $this->licensed();
        $mail = new DayLicenseIssued($application);
        $url = route('licenses.show', $application->license_token);

        $mail->assertSeeInHtml($url, false)
            ->assertSeeInHtml('personal and non-transferable')
            ->assertSeeInHtml('20270110-0001')
            ->assertSeeInHtml('Valid For')
            ->assertSeeInHtml('Jan 23 – 24, 2027')
            ->assertDontSeeInHtml('Race Date')
            ->assertSeeInText($url)
            ->assertSeeInText('Valid For: Jan 23 – 24, 2027')
            ->assertSeeInText('personal and non-transferable');

        foreach (['Makati', '09171234567', '1996', '10/02/1996', 'Feb 10, 1996'] as $private) {
            $mail->assertDontSeeInHtml($private)->assertDontSeeInText($private);
        }
    }

    public function test_the_license_card_shows_valid_for_and_the_gate_qr_on_its_front(): void
    {
        $application = $this->licensed();
        $this->travelTo('2027-01-22 10:00');

        $page = $this->get(route('licenses.show', $application->license_token))
            ->assertOk()
            ->assertSee('data-flip-card', false)
            ->assertSee('Day License')
            ->assertSee('MARIA L. REYES')
            ->assertSee('SLALOM')
            ->assertSee('MAE')
            ->assertSee('FEBRUARY 10, 1996')
            ->assertSee('MANILA')
            ->assertSee('Valid For')
            ->assertSee('JAN 23 – 24, 2027')
            ->assertDontSee('Valid Until')
            ->assertDontSee('data-qr', false)
            ->assertSee('Acknowledgement of Risk')
            ->assertSee('MARIA LUNA REYES')
            ->assertSee('Name of License Holder')
            ->assertSee('Not Yet Valid')
            ->assertSee('20270110-0001')
            ->assertSeeText('Valid for Round 2 · Jan 23 – 24, 2027')
            ->assertDontSee('data-expired-stamp', false)
            ->assertSee('m••••@example.com')
            ->assertSee('e-License Pass')
            ->assertDontSee('Payment');

        $html = $page->getContent();
        $front = substr($html, strpos($html, 'data-card-face="front"'), strpos($html, 'data-card-face="back"') - strpos($html, 'data-card-face="front"'));
        $this->assertMatchesRegularExpression('/data-gate-qr.*?aria-label="Gate check QR">\s*<svg/s', $front);
        $this->assertSame(1, substr_count($html, 'data-gate-qr'));
    }

    public function test_after_the_event_the_license_stays_open_but_is_marked_expired(): void
    {
        $application = $this->licensed();
        $this->travelTo('2027-01-25 09:00');

        $this->get(route('licenses.show', $application->license_token))
            ->assertOk()
            ->assertSee('data-expired-stamp', false)
            ->assertSee('This Day License was for Round 2 · Jan 23 – 24, 2027 and has expired.', false)
            ->assertDontSee('Your Day License is ready.')
            ->assertSee('MARIA L. REYES')
            ->assertSee('JAN 23 – 24, 2027');
    }

    public function test_unknown_tokens_are_not_found(): void
    {
        $token = Str::random(40);

        $this->get("/license/{$token}")->assertNotFound();
        $this->get("/verify/{$token}")->assertNotFound();
        $this->get("/license/{$token}/photo")->assertNotFound();
    }

    public function test_the_verify_page_is_valid_for_every_day_of_the_round(): void
    {
        $application = $this->licensed();
        $url = route('licenses.verify', $application->license_token);

        $this->travelTo('2027-01-22 18:00');
        $this->get($url)->assertOk()->assertSee('Not Yet Valid')->assertSee('Hold entry')->assertSee('Jan 23 – 24, 2027')->assertDontSee('Race date');

        $this->travelTo('2027-01-23 07:00');
        $this->get($url)->assertOk()->assertSee('Valid')->assertSee('Admit')->assertSee('Maria Luna Reyes')
            ->assertSee('20270110-0001')->assertSee('Round 2')->assertSee('Event date')->assertDontSee('Do not admit');

        $this->travelTo('2027-01-24 23:00');
        $this->get($url)->assertOk()->assertSee('Admit')->assertDontSee('Do not admit');

        $this->travelTo('2027-01-25 07:00');
        $this->get($url)->assertOk()->assertSee('Expired')->assertSee('Do not admit')->assertSee('That event has ended.')->assertSee('bg-red-600', false);
    }

    public function test_a_license_for_a_deleted_event_is_not_valid(): void
    {
        $application = $this->licensed();
        DB::table('motorsports_events')->where('event_id', $application->event_id)->update(['deleted_at' => now()]);
        $this->travelTo('2027-01-23 10:00');

        $this->get(route('licenses.verify', $application->license_token))->assertOk()
            ->assertSee('Invalid / Not Found')->assertSee('Do not admit')->assertSee('Refer the driver to the AAP officials.');
    }

    public function test_the_photo_is_served_by_license_token_only(): void
    {
        $application = $this->licensed();

        $this->get(route('licenses.photo', $application->license_token))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_the_submitted_page_sends_the_applying_browser_to_its_license(): void
    {
        $application = $this->licensed();

        $this->withSession(['ms_applications' => [(int) $application->application_id]])->get(route('applications.submitted', $application))
            ->assertRedirect(route('licenses.show', $application->license_token));
    }

    public function test_the_submitted_page_never_reveals_the_license_link_to_another_browser(): void
    {
        $application = $this->licensed();

        $this->get(route('applications.submitted', $application))
            ->assertOk()
            ->assertSee('Your Day License is ready')
            ->assertSee('m••••@example.com')
            ->assertSee('Jan 23 – 24, 2027')
            ->assertDontSee($application->license_token);
    }

    public function test_an_application_verified_before_licenses_existed_gets_its_license_in_the_applying_browser(): void
    {
        Mail::fake();
        $application = $this->application();

        $response = $this->withSession(['ms_applications' => [(int) $application->application_id]])->get(route('applications.submitted', $application));

        $application->refresh();
        $this->assertTrue($application->isLicensed());
        $response->assertRedirect(route('licenses.show', $application->license_token));
        Mail::assertSent(DayLicenseIssued::class, 1);
    }
}
