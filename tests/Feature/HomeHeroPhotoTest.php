<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomeHeroPhotoTest extends TestCase
{
    private array $eventIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! str_ends_with((string) config('database.connections.'.config('database.default').'.database'), '_test')
            || ! Schema::hasColumn('motorsports_events', 'header_image_path')) {
            $this->markTestSkipped('Requires a *_test database with the motorsports tables.');
        }

        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        DB::table('motorsports_events')->whereIn('event_id', $this->eventIds)->delete();

        parent::tearDown();
    }

    private function event(?string $photo, bool $active, int $yearsAhead, bool $fileExists = true): void
    {
        if ($photo && $fileExists) {
            Storage::disk('public')->put($photo, 'x');
        }

        $this->eventIds[] = DB::table('motorsports_events')->insertGetId([
            'title' => 'Hero Cup '.Str::random(4), 'discipline_category' => 'event',
            'starts_at' => now()->addYears($yearsAhead), 'ends_at' => now()->addYears($yearsAhead)->addDay(),
            'qr_token' => Str::random(40), 'is_active' => $active, 'header_image_path' => $photo,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_home_uses_the_newest_active_event_photo_on_this_server(): void
    {
        $this->event('motorsports/events/older.jpg', true, 50);
        $this->event('motorsports/events/newest.jpg', true, 60);
        $this->event('motorsports/events/inactive.jpg', false, 70);
        $this->event('motorsports/events/never-arrived.jpg', true, 80, fileExists: false);
        $this->event(null, true, 90);

        $this->get('/')
            ->assertOk()
            ->assertSee('--hero-image: url(&#039;'.route('media', ['path' => 'motorsports/events/newest.jpg']), false)
            ->assertDontSee('older.jpg')
            ->assertDontSee('inactive.jpg')
            ->assertDontSee('never-arrived.jpg');
    }
}
