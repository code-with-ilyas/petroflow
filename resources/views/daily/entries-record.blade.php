@extends('layouts.dashboard')
@section('title', 'Daily Entries Record')
@section('content')
<div class="space-y-3">
    <div class="pf-page-head flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-lg font-extrabold text-navy-800">Daily Entries Record — {{ $station->name }}</h1>
        <div class="flex items-center gap-1.5 text-xs">
            <form method="GET" action="{{ route('daily-entries-record.index') }}" class="flex items-center gap-1.5">
                <select name="date" class="h-10 px-2 rounded-xl border border-slate-300 font-bold" onchange="this.form.requestSubmit()">
                    @forelse ($entryDates as $d)
                        <option value="{{ $d }}" @selected($d === $date)>{{ \Illuminate\Support\Carbon::parse($d)->format('d-m-Y') }}</option>
                    @empty
                        <option value="{{ $date }}">{{ \Illuminate\Support\Carbon::parse($date)->format('d-m-Y') }}</option>
                    @endforelse
                </select>
                <input type="date" name="date" value="{{ $date }}" class="h-10 px-2 rounded-xl border border-slate-300 font-bold" onchange="this.form.requestSubmit()">
            </form>
            <a href="{{ route('daily-entries-record.print', ['date' => $date, 'auto' => 1]) }}" target="_blank" class="h-10 px-4 inline-flex items-center rounded-xl bg-navy-800 text-white font-extrabold whitespace-nowrap">Print A4</a>
        </div>
    </div>
    @include('daily.partials.entries-record-body')
</div>
@endsection
