<?php

namespace Tests\Feature;

use App\Http\Controllers\IdPhotoController;
use App\Models\MotorsportApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

// Same guards as VerifyMobileTest: runs only on a *_test Central DB that has the motorsports tables.
class IdPhotoTest extends TestCase
{
    private ?int $eventId = null;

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
        config(['services.motorsports.media_key' => 'shared-secret']);
    }

    protected function tearDown(): void
    {
        if ($this->eventId) {
            DB::table('motorsports_applications')->where('event_id', $this->eventId)->delete();
            DB::table('motorsports_events')->where('event_id', $this->eventId)->delete();
        }

        parent::tearDown();
    }

    private function application(bool $withPhoto = true): MotorsportApplication
    {
        $this->eventId = DB::table('motorsports_events')->insertGetId([
            'title' => 'Photo Cup '.Str::random(4), 'discipline_category' => 'event',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
            'qr_token' => Str::random(40), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($withPhoto) {
            Storage::disk('local')->putFileAs('motorsports/id-photos', UploadedFile::fake()->image('id.jpg', 60, 60), 'racer.jpg');
        }

        return MotorsportApplication::create([
            'event_id' => $this->eventId, 'id_photo_path' => 'motorsports/id-photos/racer.jpg',
            'last_name' => 'Reyes', 'first_name' => 'Maria', 'address' => 'Makati', 'mobile_no' => '09171234567',
            'email' => 'maria@example.com', 'birthdate' => '1996-02-10', 'birthplace' => 'Manila',
            'discipline_type_id' => 1, 'discipline_name' => 'Slalom', 'discipline_category' => 'event',
            'prize_amount' => 500, 'round' => 'Round 2',
        ]);
    }

    private function signedUrl(MotorsportApplication $application, int $expires, ?string $signature = null): string
    {
        $signature ??= IdPhotoController::signature($application->reference_no, $expires);

        return "/media/id-photo/{$application->reference_no}?expires={$expires}&signature={$signature}";
    }

    public function test_a_signed_link_serves_the_photo_the_way_mobility_x_signs_it(): void
    {
        $application = $this->application();
        $expires = now()->addMinutes(30)->timestamp;
        $mobilityXSignature = hash_hmac('sha256', $application->reference_no.'|'.$expires, 'shared-secret');

        $this->get($this->signedUrl($application, $expires, $mobilityXSignature))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_an_older_style_reference_no_still_opens_its_photo(): void
    {
        $application = $this->application();
        $application->forceFill(['reference_no' => 'MS-261220-'.Str::upper(Str::random(6))])->save();

        $this->get($this->signedUrl($application, now()->addMinutes(30)->timestamp))->assertOk();
    }

    public function test_expired_or_tampered_links_are_refused(): void
    {
        $application = $this->application();

        $this->get($this->signedUrl($application, now()->subMinute()->timestamp))->assertForbidden();
        $this->get($this->signedUrl($application, now()->addMinutes(30)->timestamp, str_repeat('0', 64)))->assertForbidden();
        $this->get("/media/id-photo/{$application->reference_no}")->assertForbidden();
    }

    public function test_nothing_is_served_until_the_shared_key_is_set(): void
    {
        $application = $this->application();
        $url = $this->signedUrl($application, now()->addMinutes(30)->timestamp);
        config(['services.motorsports.media_key' => '']);

        $this->get($url)->assertForbidden();
    }

    public function test_a_missing_photo_is_not_found(): void
    {
        $application = $this->application(withPhoto: false);

        $this->get($this->signedUrl($application, now()->addMinutes(30)->timestamp))->assertNotFound();
    }
}
