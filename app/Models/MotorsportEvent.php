<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

// Read only here: events are created in Mobility X → CMS → Motorsports.
// validity() and dateRangeLabel() mirror App\Models\Central\Motorsports\MotorsportEvent in Mobility X.
class MotorsportEvent extends Model
{
    use SoftDeletes;

    protected $table = 'motorsports_events';

    protected $primaryKey = 'event_id';

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeWithHeaderImage(Builder $query): Builder
    {
        return $query->whereNotNull('header_image_path');
    }

    /** The newest active event's photo for pages that belong to no event; empty when none is on this server. */
    public static function latestHeroStyle(): string
    {
        return static::active()->withHeaderImage()->latest('starts_at')->limit(5)->get()
            ->map->heroStyle()
            ->first(fn (string $style) => $style !== '', '');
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

    /** upcoming, ongoing or expired, to the minute of starts_at / ends_at. */
    public function validity(?CarbonInterface $on = null): string
    {
        $now = $on ?? now();

        if ($now->lt($this->starts_at)) {
            return 'upcoming';
        }

        return $now->gt($this->ends_at) ? 'expired' : 'ongoing';
    }

    /** Open while it runs and while it offers at least one discipline. */
    public function isOpen(?CarbonInterface $on = null): bool
    {
        return $this->validity($on) === 'ongoing' && $this->offeredDisciplines()->exists();
    }

    /**
     * The header photo uploaded in the Mobility X CMS, served from this site's /media route.
     * Null when the file isn't on this server's disk, so the default race photo shows instead.
     */
    public function headerImageUrl(): ?string
    {
        if (blank($this->header_image_path) || ! Storage::disk('public')->exists($this->header_image_path)) {
            return null;
        }

        return route('media', ['path' => $this->header_image_path]);
    }

    /** Inline style handing the event's photo to .hero-race; empty when it has none. */
    public function heroStyle(): string
    {
        $url = $this->headerImageUrl();

        return $url ? "--hero-image: url('{$url}')" : '';
    }

    public function dateRangeLabel(): string
    {
        if ($this->starts_at->isSameDay($this->ends_at)) {
            return $this->starts_at->format('M d, Y · g:i A').' – '.$this->ends_at->format('g:i A');
        }

        return $this->starts_at->format('M d, Y g:i A').' – '.$this->ends_at->format('M d, Y g:i A');
    }
}
