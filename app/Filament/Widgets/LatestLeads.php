<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Support\LeadPeriod;
use App\Support\LeadSource;
use Filament\Actions\Action;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class LatestLeads extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Latest enquiries';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => LeadPeriod::apply(Lead::query(), $this->pageFilters ?? ['period' => LeadPeriod::DEFAULT])->latest()->limit(10))
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d M, h:i A')->description(fn (Lead $r) => $r->created_at?->diffForHumans()),
                TextColumn::make('name')->weight('bold')->placeholder('—'),
                TextColumn::make('mobile')->copyable()->placeholder('—'),
                TextColumn::make('item')->label('Enquiry for')->placeholder('—'),
                TextColumn::make('source')->badge()->visible(fn () => Lead::hasSource())->state(fn (Lead $r) => LeadSource::label($r->source))
                    ->color(fn (Lead $r) => LeadSource::color($r->source)),
                SelectColumn::make('status')->options(Lead::STATUSES)->selectablePlaceholder(false),
            ])
            ->recordActions([
                Action::make('open')->label('Open')->url(fn (Lead $r) => LeadResource::getUrl('view', ['record' => $r])),
            ])
            ->emptyStateHeading('No enquiries in this period')
            ->emptyStateDescription('Choose other dates above. Enquiries from the website forms appear here.');
    }
}
