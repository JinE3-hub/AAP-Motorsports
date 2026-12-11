<?php

namespace Tests\Feature;

use App\Models\MotorsportEvent;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeaderImageFallbackTest extends TestCase
{
    private function event(?string $path): MotorsportEvent
    {
        return (new MotorsportEvent)->forceFill(['header_image_path' => $path]);
    }

    public function test_an_event_whose_photo_is_on_this_server_uses_it(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('motorsports/events/abc-123.jpg', 'x');

        $event = $this->event('motorsports/events/abc-123.jpg');

        $this->assertStringEndsWith('/media/motorsports/events/abc-123.jpg', $event->headerImageUrl());
        $this->assertStringContainsString('--hero-image', $event->heroStyle());
    }

    public function test_a_missing_or_blank_photo_falls_back_to_the_default(): void
    {
        Storage::fake('public');

        foreach (['motorsports/events/never-arrived.jpg', null] as $path) {
            $this->assertNull($this->event($path)->headerImageUrl());
            $this->assertSame('', $this->event($path)->heroStyle());
        }
    }
}
