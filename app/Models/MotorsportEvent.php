<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// Read only here: events are created in Mobility X → CMS → Motorsports.
// registrationOpensAt(), registrationOpensLabel(), roundLabel() and eventDateLabel() mirror App\Models\Central\Motorsports\MotorsportEvent in Mobility X.
class MotorsportEvent extends Model
{
    use SoftDeletes;

    protected $table = 'motorsports_events';

    protected $primaryKey = 'event_id';

    protected $casts = [
        'round' => 'integer',
        'registration_opens_at' => 'datetime',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** The disciplines chosen for this event in the CMS. */
    public function disciplines(): BelongsToMany
    {
        return $this->belongsToMany(DisciplineType::class, 'motorsports_event_disciplines', 'event_id', 'discipline_type_id');
    }

    /** The disciplines an applicant may choose: the event's own, still active Event disciplines. */
    public function offeredDisciplines(): BelongsToMany
    {
        return $this->disciplines()->active()->forEvents()->orderBy('name');
    }

    public function registrationOpensAt(): CarbonInterface
    {
        return $this->registration_opens_at?->copy() ?? $this->starts_at->copy();
    }

    /** "Dec 01, 2026", with the time only when registration opens later than midnight. */
    public function registrationOpensLabel(): string
    {
        $opens = $this->registrationOpensAt();

        return $opens->format('H:i') === '00:00' ? $opens->format('M d, Y') : $opens->format('M d, Y · g:i A');
    }

    /** upcoming before the opening date, open until the event ends, then closed. */
    public function registrationState(?CarbonInterface $on = null): string
    {
        $now = $on ?? now();

        return match (true) {
            $now->lt($this->registrationOpensAt()) => 'upcoming',
            $now->gt($this->ends_at) => 'closed',
            default => 'open',
        };
    }

    /** Open during the registration window while it offers at least one discipline. */
    public function isOpen(?CarbonInterface $on = null): bool
    {
        return $this->registrationState($on) === 'open' && $this->offeredDisciplines()->exists();
    }

    public function roundLabel(): ?string
    {
        return $this->round ? 'Round '.$this->round : null;
    }

    /** The event's dates without times, as racers see them: "Jan 23 – 24, 2027". */
    public function eventDateLabel(): string
    {
        $start = $this->starts_at;
        $end = $this->ends_at;

        return match (true) {
            $start->isSameDay($end) => $start->format('M d, Y'),
            $start->isSameMonth($end) => $start->format('M d').' – '.$end->format('d, Y'),
            $start->isSameYear($end) => $start->format('M d').' – '.$end->format('M d, Y'),
            default => $start->format('M d, Y').' – '.$end->format('M d, Y'),
        };
    }
}
