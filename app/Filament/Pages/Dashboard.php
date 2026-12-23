<?php

namespace App\Filament\Pages;

use App\Support\LeadPeriod;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        $isCustom = fn (Get $get) => $get('period') === 'custom';

        return $schema->components([
            Section::make()->compact()->columnSpanFull()->extraAttributes(['class' => 'hc-dash-filter'])->columns(['default' => 2, 'md' => 4, 'xl' => 6])->schema([
                ToggleButtons::make('period')->hiddenLabel()->options(LeadPeriod::OPTIONS)
                    ->default(LeadPeriod::DEFAULT)->inline()->columnSpanFull(),
                DatePicker::make('from')->label('From date')->maxDate(today())->visible($isCustom),
                DatePicker::make('until')->label('To date')->maxDate(today())->visible($isCustom),
            ]),
        ]);
    }
}
