<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Support\LeadPeriod;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [LeadResource::exportAction('export', 'Export to Excel (CSV)')];
    }

    /** The tabs are drawn in the table toolbar instead (AdminPanelProvider → lead-tabs), to save a row. */
    public function getTabsContentComponent(): Component
    {
        return parent::getTabsContentComponent()->hidden();
    }

    /** Date buttons beside the title (lead-dates.blade.php). They set the same "date" filter as the filter menu. */
    public function currentPeriod(): string
    {
        $period = $this->tableFilters['date']['period'] ?? null;

        return is_string($period) && isset(LeadPeriod::OPTIONS[$period]) ? $period : 'all';
    }

    public function setPeriod(string $period): void
    {
        if (! isset(LeadPeriod::OPTIONS[$period])) {
            return;
        }
        $old = $this->tableFilters['date'] ?? [];
        $this->tableFilters['date'] = [
            'period' => $period === 'all' ? null : $period,
            'from' => $period === 'custom' ? ($old['from'] ?? null) : null,
            'until' => $period === 'custom' ? ($old['until'] ?? null) : null,
        ];
        $this->updatedTableFilters();
    }

    /** Number on a status tab: follows the chosen dates, source and trip. */
    private function countWithStatus(string $status): int
    {
        $query = LeadPeriod::apply(Lead::query()->where('status', $status), $this->tableFilters['date'] ?? null);
        $query = LeadResource::whereSource($query, $this->tableFilters['source']['value'] ?? null);

        return LeadResource::whereTrip($query, $this->tableFilters['trip']['value'] ?? null)->count();
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All')];
        foreach (Lead::STATUSES as $key => $label) {
            $tabs[$key] = Tab::make($label)
                ->badge(fn () => $this->countWithStatus($key) ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $key));
        }

        return $tabs;
    }
}
