{{-- Date filter of the enquiries list, shown beside the page title. Same periods as on the Dashboard. --}}
@php
    $page = \Livewire\Livewire::current();
    $period = $page->currentPeriod();
@endphp
<div class="hc-lead-dates" role="group" aria-label="Date filter">
    @foreach (\App\Support\LeadPeriod::OPTIONS as $key => $label)
        <button type="button" wire:click="setPeriod('{{ $key }}')" aria-pressed="{{ $period === $key ? 'true' : 'false' }}">{{ $label }}</button>
    @endforeach
    @if ($period === 'custom')
        <span class="hc-lead-range">
            <label>From <input type="date" max="{{ today()->toDateString() }}" wire:model.live="tableFilters.date.from"></label>
            <label>To <input type="date" max="{{ today()->toDateString() }}" wire:model.live="tableFilters.date.until"></label>
        </span>
    @endif
</div>
