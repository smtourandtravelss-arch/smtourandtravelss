<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Models\Lead;
use App\Models\Setting;
use App\Support\LeadPeriod;
use App\Support\LeadSource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Enquiries (Leads)';

    protected static ?string $modelLabel = 'enquiry';

    protected static ?string $pluralModelLabel = 'enquiries';

    protected static ?int $navigationSort = -1; // right below Dashboard

    public static function getNavigationBadge(): ?string
    {
        $n = Lead::query()->where('status', 'new')->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /** Enquiries list opened with the same dates (and source / status tab) as the dashboard. */
    public static function filteredUrl(?array $filters, ?string $source = null, ?string $tab = null): string
    {
        return static::getUrl('index', array_filter([
            'tab' => $tab,
            'filters' => array_filter([
                'date' => array_filter(array_intersect_key((array) $filters, array_flip(['period', 'from', 'until']))),
                'source' => $source ? ['value' => $source] : null,
            ]),
        ]));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')->options(Lead::STATUSES)->required(),
            Textarea::make('notes')->label('Notes (only for you)')->rows(4),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Customer')->columnSpan(['lg' => 2])->columns(2)->schema([
                    TextEntry::make('name')->weight('bold')->placeholder('—'),
                    TextEntry::make('mobile')->placeholder('—')->copyable()
                        ->url(fn (Lead $r) => $r->mobile ? 'tel:+91'.$r->mobile : null),
                    TextEntry::make('email')->placeholder('—')->copyable(),
                    TextEntry::make('item')->label('Cab / enquiry for')->placeholder('—'),
                    KeyValueEntry::make('form_values')->label('All form answers')->columnSpanFull()
                        ->state(fn (Lead $r) => collect((array) $r->data)->mapWithKeys(fn ($d, $k) => [($d['label'] ?? $k) => (string) ($d['value'] ?? '')])->all())
                        ->keyLabel('Question')->valueLabel('Answer'),
                ]),
                Section::make('Details')->schema([
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => Lead::STATUSES[$state] ?? $state)->color(fn ($state) => static::statusColor($state)),
                    TextEntry::make('created_at')->label('Received')->dateTime('d M Y, h:i A'),
                    TextEntry::make('source')->badge()->visible(fn () => Lead::hasSource())->state(fn (Lead $r) => LeadSource::label($r->source))
                        ->color(fn (Lead $r) => LeadSource::color($r->source)),
                    TextEntry::make('campaign')->label('Campaign / website')->visible(fn (Lead $r) => filled($r->campaign)),
                    TextEntry::make('landing_url')->label('First page opened')->visible(fn (Lead $r) => filled($r->landing_url))
                        ->url(fn ($state) => $state, true)->limit(50),
                    TextEntry::make('form_name')->label('Form')->placeholder('—'),
                    TextEntry::make('page_url')->label('Page')->placeholder('—')->url(fn ($state) => $state, true)->limit(50),
                    IconEntry::make('mail_sent')->label('Email sent')->boolean(),
                    TextEntry::make('mail_error')->label('Email error')->color('danger')->visible(fn (Lead $r) => ! $r->mail_sent && $r->mail_error),
                    TextEntry::make('ip')->label('IP address')->placeholder('—'),
                    TextEntry::make('notes')->placeholder('No notes yet'),
                ]),
            ]),
        ]);
    }

    /** Green message after a status change, so it is clear the change was saved. */
    public static function statusSaved(Lead $lead, ?string $status): void
    {
        $label = Lead::STATUSES[$status] ?? (string) $status;
        Notification::make()->success()
            ->title('Status saved: '.$label)
            ->body(trim(($lead->name ?: 'Enquiry').' '.($lead->mobile ? '· '.$lead->mobile : '')).' — now in the "'.$label.'" tab.')
            ->send();
    }

    /** "2026-12-26" + "10:00" → "26 Dec, 10:00 AM"; anything else is shown as it was sent. */
    private static function pickupTime(Lead $r): ?string
    {
        $date = trim((string) ($r->data['date']['value'] ?? ''));
        $time = trim((string) ($r->data['time']['value'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && ($time === '' || preg_match('/^\d{2}:\d{2}$/', $time))) {
            return Carbon::parse($date.' '.$time)->format($time === '' ? 'd M' : 'd M, h:i A');
        }

        return trim($date.' '.$time) ?: null;
    }

    public static function whereSource(Builder $query, mixed $source): Builder
    {
        return match (true) {
            ! is_string($source) || $source === '' || ! Lead::hasSource() => $query,
            $source === 'none' => $query->whereNull('source'),
            default => $query->where('source', $source),
        };
    }

    public static function whereTrip(Builder $query, mixed $trip): Builder
    {
        return is_string($trip) && $trip !== '' ? $query->where('data->trip->value', $trip) : $query;
    }

    /** Trip types of the booking form, plus any older ones still found in saved enquiries. */
    public static function tripOptions(): array
    {
        return once(function () {
            // The site's form functions read $GLOBALS['HC'], as in EnquiryController. Put back whatever was there.
            $before = $GLOBALS['HC'] ?? null;
            \App\Services\SiteRenderer::boot();
            $GLOBALS['HC'] = ['settings' => Setting::allSettings(), 'content' => [], 'page' => 'admin', 'preview' => false];
            $form = ($f = hc_trip_field()) ? array_map('strval', hc_select_options($f)) : [];
            $GLOBALS['HC'] = $before;
            $saved = Lead::query()->whereNotNull('data->trip->value')->select('data->trip->value as trip')->distinct()->pluck('trip')->all();
            $all = array_values(array_unique(array_filter(array_merge($form, $saved), fn ($v) => is_string($v) && $v !== '')));

            return array_combine($all, $all);
        });
    }

    public static function statusColor(?string $s): string
    {
        return match ($s) {
            'new' => 'danger',
            'called' => 'info',
            'follow_up' => 'warning',
            'converted' => 'success',
            default => 'gray',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('60s')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d M, h:i A')->sortable()
                    ->description(fn (Lead $r) => $r->created_at?->diffForHumans()),
                TextColumn::make('name')->searchable()->weight('bold')->placeholder('—'),
                TextColumn::make('mobile')->searchable()->copyable()->placeholder('—'),
                // Change the status right in the list; a green "saved" message confirms it reached the server
                SelectColumn::make('status')->options(Lead::STATUSES)->selectablePlaceholder(false)
                    ->afterStateUpdated(fn (Lead $record, $state) => static::statusSaved($record, $state)),
                TextColumn::make('item')->label('Cab')->searchable()->placeholder('—')->wrap(),
                TextColumn::make('source')->badge()->visible(fn () => Lead::hasSource())->state(fn (Lead $r) => LeadSource::label($r->source))
                    ->color(fn (Lead $r) => LeadSource::color($r->source))->description(fn (Lead $r) => $r->campaign)->toggleable(),
                TextColumn::make('trip')->label('Trip')->state(fn (Lead $r) => $r->data['trip']['value'] ?? null)->badge()->color('warning')->placeholder('—')->toggleable(),
                TextColumn::make('route')->label('Pickup → Drop')->wrap()->toggleable()->placeholder('—')
                    ->state(function (Lead $r) {
                        $d = (array) $r->data;
                        $to = $d['drop']['value'] ?? ($d['package']['value'] ?? '');
                        $from = $d['pickup']['value'] ?? '';

                        return trim($from.($to !== '' ? ' → '.$to : '')) ?: null;
                    }),
                TextColumn::make('when')->label('Pickup')->toggleable()->placeholder('—')
                    ->state(fn (Lead $r) => static::pickupTime($r)),
                TextColumn::make('form_name')->label('Form')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('mail_sent')->label('Email')->boolean()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Lead::STATUSES)->multiple(),
                SelectFilter::make('source')->options(LeadSource::LABELS + ['none' => LeadSource::UNKNOWN])->visible(fn () => Lead::hasSource())
                    ->query(fn (Builder $query, array $data) => static::whereSource($query, $data['value'] ?? null))
                    ->indicateUsing(fn () => []), // Source and Trip are shown in the dropdowns above the list
                SelectFilter::make('trip')->options(fn () => static::tripOptions())
                    ->query(fn (Builder $query, array $data) => static::whereTrip($query, $data['value'] ?? null))
                    ->indicateUsing(fn () => []),
                Filter::make('date')->schema([
                    Select::make('period')->label('Date')->options(LeadPeriod::OPTIONS)->placeholder('All time')->live(),
                    DatePicker::make('from')->label('From date')->visible(fn (Get $get) => $get('period') === 'custom'),
                    DatePicker::make('until')->label('To date')->visible(fn (Get $get) => $get('period') === 'custom'),
                ])->query(fn (Builder $query, array $data) => LeadPeriod::apply($query, $data))
                    ->indicateUsing(fn () => null), // the chosen date button beside the title already shows it
            ])
            ->recordActions([
                Action::make('call')->label('Call')->icon(Heroicon::OutlinedPhone)->color('info')->iconButton()
                    ->url(fn (Lead $r) => 'tel:+91'.$r->mobile)->visible(fn (Lead $r) => filled($r->mobile)),
                Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleOvalLeft)->color('success')->iconButton()
                    ->url(fn (Lead $r) => 'https://wa.me/91'.$r->mobile, true)->visible(fn (Lead $r) => filled($r->mobile)),
                ViewAction::make()->iconButton()->tooltip('View'),
                Action::make('notes')->label('Notes')->tooltip('Status & notes')->icon(Heroicon::OutlinedPencilSquare)->iconButton()
                    ->fillForm(fn (Lead $r) => ['status' => $r->status, 'notes' => $r->notes])
                    ->schema([
                        Select::make('status')->options(Lead::STATUSES)->required(),
                        Textarea::make('notes')->rows(4),
                    ])
                    ->action(function (Lead $r, array $data) {
                        $r->update($data);
                        static::statusSaved($r, $r->status);
                    }),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('exportSelected')->label('Export selected (CSV)')->icon(Heroicon::OutlinedArrowDownTray)
                        ->action(fn (Collection $records) => static::csv($records)),
                    BulkAction::make('markCalled')->label('Mark as Called')->icon(Heroicon::OutlinedCheck)
                        ->action(function (Collection $records) {
                            $records->each->update(['status' => 'called']);
                            Notification::make()->success()->title($records->count().' enquiries marked as Called')->send();
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function exportAction(string $name, string $label): Action
    {
        return Action::make($name)->label($label)->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
            ->action(fn ($livewire) => static::csv(
                method_exists($livewire, 'getFilteredSortedTableQuery') ? $livewire->getFilteredSortedTableQuery()->get() : Lead::query()->latest()->get()
            ));
    }

    public static function csv($records)
    {
        $labels = [];
        foreach ($records as $r) {
            foreach ((array) $r->data as $k => $d) {
                $labels[$k] ??= $d['label'] ?? $k;
            }
        }
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;

        return response()->streamDownload(function () use ($records, $labels, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_merge(['Date & Time'], array_values($labels), ['Enquiry For', 'Source', 'Campaign', 'Status', 'Notes', 'Form', 'Page', 'IP']));
            foreach ($records as $r) {
                $row = [$r->created_at?->format('d M Y, h:i A')];
                foreach (array_keys($labels) as $k) {
                    $row[] = $safe($r->data[$k]['value'] ?? '');
                }
                $row = array_merge($row, [$safe($r->item), LeadSource::label($r->source), $safe($r->campaign), Lead::STATUSES[$r->status] ?? $r->status, $safe($r->notes), $safe($r->form_name), $r->page_url, $r->ip]);
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'view' => ViewLead::route('/{record}'),
        ];
    }
}
