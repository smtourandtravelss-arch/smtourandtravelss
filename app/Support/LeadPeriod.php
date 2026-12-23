<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Date filter used on the Dashboard and in Enquiries. */
class LeadPeriod
{
    public const DEFAULT = 'this_month';

    public const OPTIONS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last_7_days' => 'Last 7 days',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'all' => 'All time',
        'custom' => 'Custom',
    ];

    /** @return array{0: ?Carbon, 1: ?Carbon} first and last moment; null = no limit on that side */
    public static function range(?string $period, ?string $from = null, ?string $until = null): array
    {
        if ($period === 'custom') {
            $a = self::date($from)?->startOfDay();
            $b = self::date($until)?->endOfDay();

            return $a && $b && $a->gt($b) ? [$b->copy()->startOfDay(), $a->copy()->endOfDay()] : [$a, $b];
        }

        return match ($period) {
            'today' => [now()->startOfDay(), now()->endOfDay()],
            'yesterday' => [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()],
            'last_7_days' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'this_month' => [now()->startOfMonth(), now()->endOfMonth()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            default => [null, null],
        };
    }

    public static function apply(Builder $q, ?array $filters): Builder
    {
        [$a, $b] = self::range($filters['period'] ?? null, $filters['from'] ?? null, $filters['until'] ?? null);

        return $q->when($a, fn ($q) => $q->where('created_at', '>=', $a))->when($b, fn ($q) => $q->where('created_at', '<=', $b));
    }

    /** "This month", or the dates of a custom period. */
    public static function label(?array $filters): string
    {
        $period = $filters['period'] ?? null;
        if ($period !== 'custom') {
            return self::OPTIONS[$period] ?? self::OPTIONS['all'];
        }
        [$a, $b] = self::range('custom', $filters['from'] ?? null, $filters['until'] ?? null);

        return match (true) {
            $a && $b => $a->isSameDay($b) ? $a->format('d M Y') : $a->format('d M Y').' – '.$b->format('d M Y'),
            (bool) $a => 'From '.$a->format('d M Y'),
            (bool) $b => 'Up to '.$b->format('d M Y'),
            default => self::OPTIONS['all'],
        };
    }

    private static function date(?string $v): ?Carbon
    {
        try {
            return filled($v) ? Carbon::parse($v) : null;
        } catch (\Throwable) {
            return null; // hand-edited address
        }
    }
}
