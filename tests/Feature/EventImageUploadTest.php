<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventImageUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['services.motorsports.media_key' => 'shared-secret']);
    }

    /** Signed the way Mobility X's MotorsportsAsset signs it. */
    private function headers(string $action, string $subject, ?int $timestamp = null, string $key = 'shared-secret'): array
    {
        $timestamp ??= now()->timestamp;

        return [
            'X-Motorsports-Timestamp' => (string) $timestamp,
            'X-Motorsports-Signature' => hash_hmac('sha256', $timestamp.'|'.$action.'|'.$subject, $key),
        ];
    }

    private function upload(UploadedFile $image, array $headers)
    {
        return $this->withHeaders($headers)->post('/media/events', ['image' => $image], ['Accept' => 'application/json']);
    }

    /** Laravel skips the CSRF check in tests, so this guards the exemption the CMS relies on. */
    public function test_the_upload_endpoint_is_exempt_from_csrf(): void
    {
        $this->assertContains('media/events', app(ValidateCsrfToken::class)->getExcludedPaths());
    }

    public function test_a_signed_upload_is_stored_on_the_public_disk_and_served(): void
    {
        $image = UploadedFile::fake()->image('header.jpg', 1600, 500);

        $path = $this->upload($image, $this->headers('store', hash_file('sha256', $image->getRealPath())))
            ->assertCreated()
            ->json('path');

        $this->assertMatchesRegularExpression('#^motorsports/events/[A-Za-z0-9_-]+\.jpg$#', $path);
        Storage::disk('public')->assertExists($path);
        $this->get('/media/'.$path)->assertOk();
    }

    public function test_unsigned_tampered_or_stale_uploads_are_refused(): void
    {
        $image = UploadedFile::fake()->image('header.jpg', 1600, 500);
        $hash = hash_file('sha256', $image->getRealPath());

        $this->upload($image, [])->assertForbidden();
        $this->upload($image, $this->headers('store', $hash, key: 'wrong-key'))->assertForbidden();
        $this->upload($image, $this->headers('store', str_repeat('0', 64)))->assertForbidden();
        $this->upload($image, $this->headers('store', $hash, now()->subMinutes(10)->timestamp))->assertForbidden();

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_nothing_is_accepted_until_the_shared_key_is_set(): void
    {
        $image = UploadedFile::fake()->image('header.jpg', 1600, 500);
        $headers = $this->headers('store', hash_file('sha256', $image->getRealPath()));
        config(['services.motorsports.media_key' => '']);

        $this->upload($image, $headers)->assertForbidden();
    }

    public function test_only_images_are_accepted(): void
    {
        $file = UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf');

        $this->upload($file, $this->headers('store', hash_file('sha256', $file->getRealPath())))->assertUnprocessable();
    }

    public function test_a_signed_delete_removes_the_photo(): void
    {
        $path = 'motorsports/events/abc-123.jpg';
        Storage::disk('public')->put($path, 'x');

        $this->withHeaders($this->headers('delete', $path))->deleteJson('/media/events', ['path' => $path])->assertOk();
        Storage::disk('public')->assertMissing($path);

        $this->withHeaders($this->headers('delete', $path))->deleteJson('/media/events', ['path' => $path])->assertOk();
    }

    public function test_deletes_outside_the_event_folder_or_unsigned_are_refused(): void
    {
        Storage::disk('public')->put('motorsports/id-photos/secret.jpg', 'x');
        Storage::disk('public')->put('motorsports/events/keep.jpg', 'x');

        $outside = 'motorsports/events/../id-photos/secret.jpg';
        $this->withHeaders($this->headers('delete', $outside))->deleteJson('/media/events', ['path' => $outside])->assertUnprocessable();
        $this->deleteJson('/media/events', ['path' => 'motorsports/events/keep.jpg'])->assertForbidden();

        Storage::disk('public')->assertExists('motorsports/id-photos/secret.jpg');
        Storage::disk('public')->assertExists('motorsports/events/keep.jpg');
    }
}
