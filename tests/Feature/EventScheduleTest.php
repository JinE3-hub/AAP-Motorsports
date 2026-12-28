<?php

namespace Tests\Feature;

use App\Models\MotorsportApplication;
use App\Models\MotorsportEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// The date rules need no database: the event is built in memory.
class EventScheduleTest extends TestCase
{
    private function event(string $startsAt, string $endsAt, ?string $opensOn = null): MotorsportEvent
    {
        return (new MotorsportEvent)->forceFill(['starts_at' => $startsAt, 'ends_at' => $endsAt, 'registration_opens_at' => $opensOn]);
    }

    private function license(MotorsportEvent $event, string $status = MotorsportApplication::STATUS_LICENSED): MotorsportApplication
    {
        return (new MotorsportApplication)
            ->forceFill(['status' => $status, 'license_token' => str_repeat('a', 40)])
            ->setRelation('event', $event);
    }

    public function test_the_event_date_label_shows_dates_only(): void
    {
        $this->assertSame('Jan 23, 2027', $this->event('2027-01-23 08:00', '2027-01-23 17:00')->eventDateLabel());
        $this->assertSame('Jan 23 – 24, 2027', $this->event('2027-01-23 08:00', '2027-01-24 17:00')->eventDateLabel());
        $this->assertSame('Jan 31 – Feb 01, 2027', $this->event('2027-01-31 08:00', '2027-02-01 17:00')->eventDateLabel());
        $this->assertSame('Dec 31, 2026 – Jan 01, 2027', $this->event('2026-12-31 08:00', '2027-01-01 17:00')->eventDateLabel());
    }

    public function test_the_round_label(): void
    {
        $this->assertSame('Round 3', $this->event('2027-01-23', '2027-01-24')->forceFill(['round' => 3])->roundLabel());
        $this->assertNull($this->event('2027-01-23', '2027-01-24')->roundLabel());
    }

    public function test_registration_opens_at_the_start_of_its_opening_date_and_closes_when_the_event_ends(): void
    {
        $event = $this->event('2027-01-23 08:00', '2027-01-24 17:00', '2027-01-10');

        $this->assertSame('upcoming', $event->registrationState($this->at('2027-01-09 23:59')));
        $this->assertSame('open', $event->registrationState($this->at('2027-01-10 00:00')));
        $this->assertSame('open', $event->registrationState($this->at('2027-01-24 17:00')));
        $this->assertSame('closed', $event->registrationState($this->at('2027-01-24 17:01')));
    }

    public function test_registration_opens_at_its_opening_time_and_labels_the_time_only_when_set(): void
    {
        $event = $this->event('2027-01-23 08:00', '2027-01-24 17:00', '2027-01-10 15:00');

        $this->assertSame('upcoming', $event->registrationState($this->at('2027-01-10 14:59')));
        $this->assertSame('open', $event->registrationState($this->at('2027-01-10 15:00')));
        $this->assertSame('Jan 10, 2027 · 3:00 PM', $event->registrationOpensLabel());
        $this->assertSame('Jan 10, 2027', $this->event('2027-01-23 08:00', '2027-01-24 17:00', '2027-01-10')->registrationOpensLabel());
    }

    public function test_without_an_opening_date_registration_opens_when_the_event_starts(): void
    {
        $event = $this->event('2027-01-23 08:00', '2027-01-24 17:00');

        $this->assertSame('upcoming', $event->registrationState($this->at('2027-01-23 07:59')));
        $this->assertSame('open', $event->registrationState($this->at('2027-01-23 08:00')));
    }

    public function test_a_day_license_is_valid_for_every_day_of_the_round(): void
    {
        $license = $this->license($this->event('2027-01-23 08:00', '2027-01-24 17:00'));

        $this->assertSame('upcoming', $license->licenseState($this->at('2027-01-22 23:59')));
        $this->assertSame('valid', $license->licenseState($this->at('2027-01-23 00:00')));
        $this->assertSame('valid', $license->licenseState($this->at('2027-01-24 23:59')));
        $this->assertSame('expired', $license->licenseState($this->at('2027-01-25 00:00')));
    }

    public function test_an_unlicensed_application_or_a_missing_event_is_invalid(): void
    {
        $event = $this->event('2027-01-23 08:00', '2027-01-24 17:00');

        $this->assertSame('invalid', $this->license($event, MotorsportApplication::STATUS_OTP_VERIFIED)->licenseState($this->at('2027-01-23 10:00')));
        $this->assertSame('invalid', $this->license($event)->setRelation('event', null)->licenseState($this->at('2027-01-23 10:00')));
    }

    private function at(string $time): CarbonInterface
    {
        return Carbon::parse($time);
    }
}
