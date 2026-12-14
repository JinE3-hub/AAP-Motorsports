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
        if (! Schema::hasColumn('motorsports_applications', 'license_token')) {
            $this->markTestSkipped('Run the motorsports Central migrations from Mobility X first.');
        }

        Storage::fake('local');
        config(['services.motorsports.payment_enabled' => false]);
    }

    protected function tearDown(): void
    {
        if ($this->eventIds) {
            DB::table('motorsports_applications')->whereIn('event_id', $this->eventIds)->delete();
            DB::table('motorsports_events')->whereIn('event_id', $this->eventIds)->delete();
        }

        parent::tearDown();
    }

    private function application(array $attributes = []): MotorsportApplication
    {
        $eventId = $this->eventIds[] = DB::table('motorsports_events')->insertGetId([
            'title' => 'License Cup '.Str::random(4), 'discipline_category' => 'event',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
            'qr_token' => Str::random(40), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Storage::disk('local')->putFileAs('motorsports/id-photos', UploadedFile::fake()->image('id.jpg', 60, 60), 'racer.jpg');

        $application = MotorsportApplication::create($attributes + [
            'event_id' => $eventId, 'id_photo_path' => 'motorsports/id-photos/racer.jpg',
            'last_name' => 'Reyes', 'first_name' => 'Maria', 'middle_name' => 'Luna', 'nickname' => 'Mae',
            'address' => 'Makati', 'mobile_no' => '09171234567', 'email' => 'maria@example.com', 'birthdate' => '1996-02-10',
            'birthplace' => 'Manila', 'discipline_type_id' => 1, 'discipline_name' => 'Slalom',
            'discipline_category' => 'event', 'prize_amount' => 500, 'round' => 'Round 2', 'race_date' => '2026-12-20',
            'status' => MotorsportApplication::STATUS_OTP_VERIFIED,
        ]);

        return $application;
    }

    private function licensed(array $attributes = []): MotorsportApplication
    {
        $application = $this->application($attributes);
        $application->issueLicense();

        return $application->fresh();
    }

    public function test_issuing_twice_keeps_the_first_license_number_and_link(): void
    {
        $application = $this->licensed();
        $first = [$application->license_no, $application->license_token];

        $application->issueLicense();

        $this->assertSame($first, [$application->fresh()->license_no, $application->fresh()->license_token]);
    }

    public function test_the_backup_email_links_the_license_but_carries_no_private_details(): void
    {
        $application = $this->licensed();
        $mail = new DayLicenseIssued($application);
        $url = route('licenses.show', $application->license_token);

        $mail->assertSeeInHtml($url, false)
            ->assertSeeInHtml('personal and non-transferable')
            ->assertSeeInText($url)
            ->assertSeeInText('personal and non-transferable');

        foreach (['Makati', '09171234567', '1996', '10/02/1996', 'Feb 10, 1996'] as $private) {
            $mail->assertDontSeeInHtml($private)->assertDontSeeInText($private);
        }
    }

    public function test_the_license_page_shows_the_card_and_a_gate_check_qr_below_it(): void
    {
        $application = $this->licensed();
        $this->travelTo('2026-12-19 10:00');

        $this->get(route('licenses.show', $application->license_token))
            ->assertOk()
            ->assertSee('data-flip-card', false)
            ->assertSee('data-card-face="front"', false)
            ->assertSee('ms-flip-back', false)
            ->assertSee('data-qr', false)
            ->assertSee('data-verify-url="'.route('licenses.verify', $application->license_token).'"', false)
            ->assertSee('Gate check')
            ->assertSee('Day License')
            ->assertSee('MARIA L. REYES')
            ->assertSee('SLALOM')
            ->assertSee('MAE')
            ->assertSee('FEBRUARY 10, 1996')
            ->assertSee('MANILA')
            ->assertSee('Valid Until')
            ->assertSee('DEC 20, 2026')
            ->assertDontSee('License Type')
            ->assertSee('Acknowledgement of Risk')
            ->assertSee('MARIA LUNA REYES')
            ->assertSee('Name of License Holder')
            ->assertSee('Upcoming')
            ->assertDontSee('data-expired-stamp', false)
            ->assertSee('m••••@example.com')
            ->assertSee('e-License Pass')
            ->assertDontSee('Payment');
    }

    public function test_after_race_day_the_license_stays_open_but_is_marked_expired(): void
    {
        $application = $this->licensed();
        $this->travelTo('2026-12-21 09:00');

        $this->get(route('licenses.show', $application->license_token))
            ->assertOk()
            ->assertSee('data-expired-stamp', false)
            ->assertSee('This Day License was for Sunday, Dec 20, 2026 and has expired.')
            ->assertDontSee('Show it at the gate on race day.')
            ->assertSee('MARIA L. REYES')
            ->assertSee('SLALOM')
            ->assertSee('DEC 20, 2026');
    }

    public function test_unknown_tokens_are_not_found(): void
    {
        $token = Str::random(40);

        $this->get("/license/{$token}")->assertNotFound();
        $this->get("/verify/{$token}")->assertNotFound();
        $this->get("/license/{$token}/photo")->assertNotFound();
    }

    public function test_the_verify_page_is_valid_only_on_the_race_date(): void
    {
        $application = $this->licensed();
        $url = route('licenses.verify', $application->license_token);

        $this->travelTo('2026-12-19 18:00');
        $this->get($url)->assertOk()->assertSee('Not valid today')->assertSee('Hold entry')->assertSee('Sunday, Dec 20, 2026');

        $this->travelTo('2026-12-20 07:00');
        $this->get($url)->assertOk()->assertSee('Valid today')->assertSee('Admit')->assertSee('Maria Luna Reyes')->assertSee($application->license_no);

        $this->travelTo('2026-12-21 07:00');
        $this->get($url)->assertOk()->assertSee('Expired')->assertSee('Do not admit')->assertSee('That race day has passed.')->assertSee('bg-red-600', false);
    }

    public function test_a_license_for_a_deleted_event_is_not_valid(): void
    {
        $application = $this->licensed();
        DB::table('motorsports_events')->where('event_id', $application->event_id)->update(['deleted_at' => now()]);
        $this->travelTo('2026-12-20 07:00');

        $this->get(route('licenses.verify', $application->license_token))->assertOk()
            ->assertSee('Invalid license')->assertSee('Do not admit')->assertSee('Refer the driver to the AAP officials.');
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
