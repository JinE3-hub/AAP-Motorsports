<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_the_home_page_explains_how_to_get_a_day_license(): void
    {
        config(['services.motorsports.payment_enabled' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('AAP Motorsports Event Day License')
            ->assertSee('Checked at the Gate')
            ->assertSee('Ready to Race?')
            ->assertSee('Before You Apply')
            ->assertSee('3 Simple Steps')
            ->assertSee('Get Your Day License')
            ->assertDontSee('Pay the Fee')
            ->assertDontSee('GCash, Maya or card for the license fee')
            ->assertSee('href="https://www.aap.org.ph/privacy-policy"', false)
            ->assertSee('Terms and Privacy Policy');
    }

    public function test_the_payment_step_shows_only_while_payment_is_on(): void
    {
        config(['services.motorsports.payment_enabled' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('4 Simple Steps')
            ->assertSee('Pay the Fee')
            ->assertSee('GCash, Maya or card for the license fee');
    }

    public function test_active_event_disciplines_show_as_chips(): void
    {
        if (! str_ends_with((string) config('database.connections.'.config('database.default').'.database'), '_test')
            || ! Schema::hasTable('motorsports_discipline_types')) {
            $this->markTestSkipped('Requires a *_test database with the motorsports tables.');
        }

        $name = 'Hill Climb '.Str::random(4);
        $hidden = 'Retired '.Str::random(4);
        $ids = collect([[$name, true], [$hidden, false]])->map(fn ($row) => DB::table('motorsports_discipline_types')->insertGetId([
            'category' => 'event', 'name' => $row[0], 'prize_amount' => 500, 'is_active' => $row[1],
            'created_at' => now(), 'updated_at' => now(),
        ]));

        try {
            $this->get('/')->assertOk()->assertSee($name)->assertDontSee($hidden);
        } finally {
            DB::table('motorsports_discipline_types')->whereIn('discipline_type_id', $ids)->delete();
        }
    }
}
