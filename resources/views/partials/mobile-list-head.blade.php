{{-- Mobile list head: Design 1 picture jaisa title, subtitle, gol search aur filter chips. Arrow nishan nahi. --}}
<div class="pf-list-head">
    <div class="pf-list-title">{{ $title }}</div>
    @if (! empty($subtitle))
        <div class="pf-list-subtitle">{{ $subtitle }}</div>
    @endif
    <input type="search" class="pf-search" placeholder="{{ $placeholder ?? 'Search name, date, amount...' }}" autocomplete="off">
    @if (! empty($chips))
        <div class="pf-chips">
            @foreach ($chips as [$pfChipValue, $pfChipLabel])
                <button type="button" class="pf-chip {{ $loop->first ? 'pf-chip-active' : '' }}" data-pf-filter="{{ $pfChipValue }}">{{ $pfChipLabel }}</button>
            @endforeach
        </div>
    @endif
</div>
