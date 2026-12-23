<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Support\LeadPeriod;
use App\Support\LeadSource;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** How many enquiries came from Google Ads, Meta, Direct … in the chosen period. */
class LeadSources extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'Where enquiries came from';

    protected int|array|null $columns = ['default' => 2, 'md' => 3, 'xl' => 5];

    private const ICONS = [
        'google_ads' => 'heroicon-o-megaphone',
        'meta' => 'heroicon-o-hand-thumb-up',
        'google_search' => 'heroicon-o-magnifying-glass',
        'direct' => 'heroicon-o-link',
        'other' => 'heroicon-o-globe-alt',
    ];

    public static function canView(): bool
    {
        return Lead::hasSource();
    }

    protected function getStats(): array
    {
        $filters = $this->pageFilters ?? ['period' => LeadPeriod::DEFAULT];
        $rows = LeadPeriod::apply(Lead::query(), $filters)->toBase()
            ->selectRaw("source, count(*) as total, sum(case when status = 'converted' then 1 else 0 end) as converted")
            ->groupBy('source')->get()->keyBy(fn ($r) => (string) $r->source);
        $all = (int) $rows->sum('total');

        $stats = [];
        foreach (LeadSource::LABELS as $key => $label) {
            $n = (int) ($rows[$key]->total ?? 0);
            $stats[] = Stat::make($label, $n)
                ->description(($all ? round($n / $all * 100) : 0).'% · '.(int) ($rows[$key]->converted ?? 0).' converted')
                ->color(LeadSource::color($key))->icon(self::ICONS[$key])
                ->url(LeadResource::filteredUrl($filters, source: $key));
        }

        return $stats;
    }

    protected function getDescription(): ?string
    {
        $filters = $this->pageFilters ?? ['period' => LeadPeriod::DEFAULT];
        $old = LeadPeriod::apply(Lead::query(), $filters)->whereNull('source')->count();

        return LeadPeriod::label($filters).($old ? ' · '.$old.' not tracked (older enquiries)' : '');
    }
}
