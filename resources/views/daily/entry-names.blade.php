@extends('layouts.dashboard')
@section('title', 'Cash Book Entry Names')
@section('content')
<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-lg font-extrabold text-navy-800">Cash Book Entry Names</h1>
        @if (($simpleMode ?? 'index') === 'index')
            <div class="flex flex-wrap items-center gap-2">
                <input type="search" id="nameSearch" placeholder="Live search…" class="pf-desktop-only h-10 w-64 px-3 rounded-xl border border-slate-300 text-sm font-bold">
                <a href="{{ route('cash-book-entry-names.create') }}" class="h-10 inline-flex items-center px-4 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-sm">+ Add Name</a>
            </div>
        @else
            <a href="{{ route('cash-book-entry-names.index') }}" class="h-10 inline-flex items-center px-4 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-navy-800 text-xs font-extrabold shadow-sm">Back to Entry Names</a>
        @endif
    </div>
    <p class="text-xs text-slate-500">Yahan ek dafa naam add karen — Cash Book mein Party / Naam field par click karte hi list mein ayega. Cash Book mein manually likha naya naam bhi khud yahan save ho jayega.</p>

    @if (($simpleMode ?? 'index') === 'create')
    <form method="POST" action="{{ route('cash-book-entry-names.store') }}" class="pf-entry-form bg-white rounded-2xl border border-slate-200/80 card-shadow p-3 grid sm:grid-cols-2 lg:grid-cols-5 gap-2 text-xs items-end" data-pf-mode="create">
        @csrf
        <input type="hidden" name="station_id" value="{{ $station->id }}">
        <label class="flex flex-col gap-1 font-extrabold text-navy-800">Naam
            <input type="text" name="name" required maxlength="255" placeholder="Masalan: Telenor Receiving" class="h-10 px-3 rounded-xl border border-slate-300 font-bold">
        </label>
        <label class="flex flex-col gap-1 font-extrabold text-navy-800">Type
            <select name="entry_type" class="h-10 px-2 rounded-xl border border-slate-300 font-bold">
                @foreach ($types as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 font-extrabold text-navy-800 lg:col-span-2">Description
            <input type="text" name="description" maxlength="255" placeholder="Optional" class="h-10 px-3 rounded-xl border border-slate-300">
        </label>
        <button class="h-10 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-extrabold whitespace-nowrap">+ Add Name</button>
    </form>
    @endif

    @if (($simpleMode ?? 'index') === 'edit' && $record)
    <form method="POST" action="{{ route('cash-book-entry-names.update', $record->id) }}" class="pf-entry-form bg-white rounded-2xl border border-slate-200/80 card-shadow p-3 grid sm:grid-cols-2 lg:grid-cols-6 gap-2 text-xs items-end" data-pf-mode="edit">
        @csrf
        <label class="flex flex-col gap-1 font-extrabold text-navy-800">Naam
            <input type="text" name="name" value="{{ old('name', $record->name) }}" required maxlength="255" class="h-10 px-3 rounded-xl border border-slate-300 font-bold">
        </label>
        <label class="flex flex-col gap-1 font-extrabold text-navy-800">Type
            <select name="entry_type" class="h-10 px-2 rounded-xl border border-slate-300 font-bold">
                @foreach ($types as $type)<option value="{{ $type }}" @selected(old('entry_type', $record->entry_type) === $type)>{{ $type }}</option>@endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1 font-extrabold text-navy-800 lg:col-span-2">Description
            <input type="text" name="description" value="{{ old('description', $record->description) }}" maxlength="255" placeholder="Optional" class="h-10 px-3 rounded-xl border border-slate-300">
        </label>
        <label class="flex flex-col gap-1 font-extrabold text-navy-800">Status
            <select name="is_active" class="h-10 px-2 rounded-xl border border-slate-300 font-bold">
                <option value="1" @selected((string) old('is_active', $record->is_active ? 1 : 0) === '1')>Active</option>
                <option value="0" @selected((string) old('is_active', $record->is_active ? 1 : 0) === '0')>Deactive</option>
            </select>
        </label>
        <button class="h-10 px-4 rounded-xl bg-navy-800 hover:bg-navy-700 text-white font-extrabold whitespace-nowrap">Save Changes</button>
    </form>
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Cash Book Entry Names', 'subtitle' => 'Naam, type aur description', 'chips' => [['all', 'All'], ['active', 'Active'], ['inactive', 'Deactive']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($names as $entryName)
                <x-mobile-card :title="$entryName->name" :subtitle="$entryName->description ?: '—'" :amount="$entryName->entry_type" :pill="$entryName->is_active ? 'Active' : 'Deactive'" :pill-type="$entryName->is_active ? 'green' : 'grey'" :status="$entryName->is_active ? 'active' : 'inactive'" :today="false">
                    <a href="{{ route('cash-book-entry-names.edit', $entryName->id) }}" class="pf-act pf-act-blue">Edit</a>
                    <button form="toggleName{{ $entryName->id }}" class="pf-act {{ $entryName->is_active ? 'pf-act-orange' : 'pf-act-green' }}">{{ $entryName->is_active ? 'Deactivate' : 'Activate' }}</button>
                    <button form="deleteName{{ $entryName->id }}" onclick="return confirm('Ye naam delete karen?')" class="pf-act pf-act-red">Delete</button>
                </x-mobile-card>
            @empty
                <div class="pf-empty">Abhi koi naam add nahi — + Add Name button se pehla naam add karen.</div>
            @endforelse
        </div>
    </section>
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
        <div class="overflow-auto max-h-[calc(100dvh-300px)]">
            <table class="w-full text-xs min-w-[820px]">
                <thead><tr class="bg-navy-800 text-white text-left sticky top-0">
                    <th class="px-3 py-2 w-14">S.No</th><th class="px-3 py-2">Naam</th><th class="px-3 py-2 w-44">Type</th>
                    <th class="px-3 py-2">Description</th><th class="px-3 py-2 w-24">Status</th><th class="px-3 py-2 w-64">Action</th>
                </tr></thead>
                <tbody>
                    @forelse ($names as $i => $entryName)
                        <tr class="border-t border-slate-100 name-row" data-search="{{ strtolower($entryName->name.' '.$entryName->entry_type) }}">
                            <td class="px-3 py-1.5">{{ $names->firstItem() + $i }}</td>
                            <td class="px-3 py-1.5 font-bold text-navy-800">{{ $entryName->name }}</td>
                            <td class="px-3 py-1.5 font-bold">{{ $entryName->entry_type }}</td>
                            <td class="px-3 py-1.5">{{ $entryName->description ?: '—' }}</td>
                            <td class="px-3 py-1.5 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full font-extrabold {{ $entryName->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $entryName->is_active ? 'Active' : 'Deactive' }}</span></td>
                            <td class="px-2 py-1 whitespace-nowrap">
                                <a href="{{ route('cash-book-entry-names.edit', $entryName->id) }}" class="px-3 py-1.5 rounded-lg bg-navy-800 text-white font-extrabold">Edit</a>
                                <button form="toggleName{{ $entryName->id }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-navy-800 font-extrabold">{{ $entryName->is_active ? 'Deactivate' : 'Activate' }}</button>
                                <button form="deleteName{{ $entryName->id }}" onclick="return confirm('Ye naam delete karen?')" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 font-extrabold">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Abhi koi naam add nahi — + Add Name button se pehla naam add karen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($names->hasPages())<div class="mt-3">{{ $names->links() }}</div>@endif
    @foreach ($names as $entryName)
        <form id="toggleName{{ $entryName->id }}" method="POST" action="{{ route('cash-book-entry-names.toggle', $entryName->id) }}" class="hidden">@csrf</form>
        <form id="deleteName{{ $entryName->id }}" method="POST" action="{{ route('cash-book-entry-names.destroy', $entryName->id) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
    @endif
</div>
@if (($simpleMode ?? 'index') === 'index')
<script>
document.getElementById('nameSearch').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('.name-row').forEach(r => r.style.display = !q || r.dataset.search.includes(q) ? '' : 'none');
});
</script>
@endif
@endsection
