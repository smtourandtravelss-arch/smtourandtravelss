{{-- Status tabs of the enquiries list, shown inside the table toolbar (same line as search and filter) --}}
@php($page = \Livewire\Livewire::current())
<x-filament::tabs label="Status" class="hc-lead-tabs">
    @foreach ($page->getCachedTabs() as $key => $tab)
        <x-filament::tabs.item
            :active="(string) $page->activeTab === (string) $key"
            :badge="$tab->getBadge()"
            wire:click="$set('activeTab', '{{ $key }}')"
        >
            {{ $tab->getLabel() }}
        </x-filament::tabs.item>
    @endforeach
</x-filament::tabs>

{{-- Source and Trip filters; "on" marks a chosen one --}}
<div class="hc-lead-selects">
    @if (\App\Models\Lead::hasSource())
        <select aria-label="Source" wire:model.live="tableFilters.source.value" @class(['on' => filled($page->tableFilters['source']['value'] ?? null)])>
            <option value="">All sources</option>
            @foreach (\App\Support\LeadSource::LABELS + ['none' => \App\Support\LeadSource::UNKNOWN] as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    @endif
    <select aria-label="Trip" wire:model.live="tableFilters.trip.value" @class(['on' => filled($page->tableFilters['trip']['value'] ?? null)])>
        <option value="">All trips</option>
        @foreach (\App\Filament\Resources\Leads\LeadResource::tripOptions() as $trip)
            <option value="{{ $trip }}">{{ $trip }}</option>
        @endforeach
    </select>
</div>
