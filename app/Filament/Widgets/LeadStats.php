<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Models\Page;
use App\Support\LeadPeriod;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LeadStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['default' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $filters = $this->pageFilters ?? ['period' => LeadPeriod::DEFAULT];
        $label = LeadPeriod::label($filters);
        $leads = fn () => LeadPeriod::apply(Lead::query(), $filters);

        $total = $leads()->count();
        $converted = $leads()->where('status', 'converted')->count();
        $avgSeo = (int) round((float) Page::query()->whereNotNull('seo_score')->where('robots_index', true)->avg('seo_score'));

        return [
            Stat::make('Total enquiries', $total)
                ->description($label)->color('primary')->icon('heroicon-o-inbox-arrow-down')
                ->url(LeadResource::filteredUrl($filters)),
            Stat::make('New enquiries', $leads()->where('status', 'new')->count())
                ->description('Not called yet')->color('danger')->icon('heroicon-o-bell-alert')
                ->url(LeadResource::filteredUrl($filters, tab: 'new')),
            Stat::make('Converted', $converted)
                ->description(($total ? round($converted / $total * 100) : 0).'% of enquiries')->color('success')->icon('heroicon-o-check-badge')
                ->url(LeadResource::filteredUrl($filters, tab: 'converted')),
            Stat::make('SEO score', $avgSeo.' / 100')
                ->description('Average of pages')->color($avgSeo >= 80 ? 'success' : ($avgSeo >= 50 ? 'warning' : 'danger'))
                ->icon('heroicon-o-magnifying-glass'),
        ];
    }
}
