@extends('layouts.print')
@section('title', 'Daily Entries Record — '.\Illuminate\Support\Carbon::parse($date)->format('d-m-Y'))
@section('doc_title', 'Daily Entries Record')
@section('doc_subtitle', $station->name.' • '.\Illuminate\Support\Carbon::parse($date)->format('d-m-Y'))
@section('content')
<div class="space-y-4">
    @include('daily.partials.entries-record-body')
</div>
@endsection
