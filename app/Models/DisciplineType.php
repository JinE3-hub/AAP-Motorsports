<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// Read only here: maintained in Mobility X → CMS → Motorsports → Discipline Types.
class DisciplineType extends Model
{
    use SoftDeletes;

    public const CATEGORY_EVENT = 'event';

    protected $table = 'motorsports_discipline_types';

    protected $primaryKey = 'discipline_type_id';

    protected $casts = [
        'prize_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForEvents(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_EVENT);
    }
}
