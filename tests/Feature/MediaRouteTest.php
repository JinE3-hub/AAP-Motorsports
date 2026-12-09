<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaRouteTest extends TestCase
{
    public function test_it_serves_an_event_header_photo_from_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('motorsports/events', UploadedFile::fake()->image('x.jpg', 40, 20), 'abc-123.jpg');

        $this->get('/media/motorsports/events/abc-123.jpg')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=86400, public');
    }

    public function test_a_missing_photo_is_not_found(): void
    {
        Storage::fake('public');

        $this->get('/media/motorsports/events/missing.jpg')->assertNotFound();
    }

    public function test_nothing_outside_the_event_photo_folder_is_served(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('motorsports/id-photos/secret.jpg', 'x');
        Storage::disk('public')->put('motorsports/events/notes.txt', 'x');

        $this->get('/media/motorsports/id-photos/secret.jpg')->assertNotFound();
        $this->get('/media/motorsports/events/notes.txt')->assertNotFound();
        $this->get('/media/motorsports/events/../id-photos/secret.jpg')->assertNotFound();
    }
}
