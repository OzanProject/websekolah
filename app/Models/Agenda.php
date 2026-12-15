<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static Builder<static> orderedUpcomingFirst()
 */
class Agenda extends Model
{
    protected $fillable = ['title', 'date', 'time', 'location'];

    protected $casts = [
        'date' => 'date',
    ];

    /**
     * Best-practice event ordering:
     * 1. Upcoming events (date >= today) on top, nearest date first (ASC).
     * 2. Past/completed events (date < today) below, most recently finished first (DESC).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOrderedUpcomingFirst(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->orderByRaw('CASE WHEN date >= ? THEN 0 ELSE 1 END ASC', [$today])
            ->orderByRaw('CASE WHEN date >= ? THEN date END ASC', [$today])
            ->orderByRaw('CASE WHEN date < ? THEN date END DESC', [$today])
            ->orderBy('id', 'asc');
    }

    public function toDisplayArray(): array
    {
        $date = Carbon::parse($this->date);

        return [
            'title' => $this->title,
            'date' => $this->date,
            'day' => $date->format('d'),
            'month' => $date->translatedFormat('M'),
            'year' => $date->format('Y'),
            'time' => $this->time,
            'location' => $this->location,
            'is_today' => $date->isToday(),
            'is_past' => $date->copy()->endOfDay()->isPast(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getOrderedForDisplay(?int $limit = null): array
    {
        $query = static::orderedUpcomingFirst();
        if ($limit !== null) {
            $query->limit($limit);
        }

        $result = [];
        foreach ($query->get() as $item) {
            /** @var self $item */
            $result[] = $item->toDisplayArray();
        }

        return $result;
    }
}
