@props([
    'title' => '',
    'subtitle' => null,
    'amount' => null,
    'pill' => null,
    'pillType' => 'grey',
    'status' => '',
    'today' => false,
])
@php $pfLetter = mb_strtoupper(mb_substr(trim((string) $title), 0, 1)) ?: '•'; @endphp
<article class="pf-card" data-status="{{ $status }}" data-today="{{ $today ? '1' : '0' }}">
    <div class="pf-avatar">{{ $pfLetter }}</div>
    <div class="pf-card-main">
        <div class="pf-card-line">
            <div class="pf-card-title">{{ $title }}</div>
            @if ($amount !== null && $amount !== '')
                <div class="pf-card-amount">{{ $amount }}</div>
            @endif
        </div>
        <div class="pf-card-line pf-card-subline">
            <div class="pf-card-subtitle">{{ $subtitle }}</div>
            @if ($pill)
                <span class="pf-pill pf-pill-{{ $pillType }}">{{ $pill }}</span>
            @endif
        </div>
        @if (trim($slot) !== '')
            <div class="pf-card-actions">{{ $slot }}</div>
        @endif
    </div>
</article>
