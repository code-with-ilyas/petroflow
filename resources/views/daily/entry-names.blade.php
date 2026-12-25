@extends('layouts.dashboard')
@section('title', 'Cash Book Entry Names')
@section('content')
<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-lg font-extrabold text-navy-800">Cash Book Entry Names</h1>
        <input type="search" id="nameSearch" placeholder="Live search…" class="h-10 w-64 px-3 rounded-xl border border-slate-300 text-sm font-bold">
    </div>
    <p class="text-xs text-slate-500">Yahan ek dafa naam add karen — Cash Book mein Party / Naam field par click karte hi list mein ayega. Cash Book mein manually likha naya naam bhi khud yahan save ho jayega.</p>

    <form method="POST" action="{{ route('cash-book-entry-names.store') }}" class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-3 grid sm:grid-cols-2 lg:grid-cols-5 gap-2 text-xs items-end">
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

    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow overflow-hidden">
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
                            <td class="px-2 py-1"><input form="editName{{ $entryName->id }}" type="text" name="name" value="{{ $entryName->name }}" required maxlength="255" class="h-9 w-full px-2.5 rounded-lg border border-slate-300 font-bold"></td>
                            <td class="px-2 py-1"><select form="editName{{ $entryName->id }}" name="entry_type" class="h-9 w-full px-2 rounded-lg border border-slate-300 font-bold">
                                @foreach ($types as $type)<option value="{{ $type }}" @selected($entryName->entry_type === $type)>{{ $type }}</option>@endforeach
                            </select></td>
                            <td class="px-2 py-1"><input form="editName{{ $entryName->id }}" type="text" name="description" value="{{ $entryName->description }}" maxlength="255" class="h-9 w-full px-2.5 rounded-lg border border-slate-300"></td>
                            <td class="px-3 py-1.5 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full font-extrabold {{ $entryName->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $entryName->is_active ? 'Active' : 'Deactive' }}</span></td>
                            <td class="px-2 py-1 whitespace-nowrap">
                                <button form="editName{{ $entryName->id }}" class="px-3 py-1.5 rounded-lg bg-navy-800 text-white font-extrabold">Save</button>
                                <button form="toggleName{{ $entryName->id }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-navy-800 font-extrabold">{{ $entryName->is_active ? 'Deactivate' : 'Activate' }}</button>
                                <button form="deleteName{{ $entryName->id }}" onclick="return confirm('Ye naam delete karen?')" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 font-extrabold">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Abhi koi naam add nahi — upar se pehla naam add karen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($names->hasPages())<div class="mt-3">{{ $names->links() }}</div>@endif
    @foreach ($names as $entryName)
        <form id="editName{{ $entryName->id }}" method="POST" action="{{ route('cash-book-entry-names.update', $entryName->id) }}" class="hidden">@csrf</form>
        <form id="toggleName{{ $entryName->id }}" method="POST" action="{{ route('cash-book-entry-names.toggle', $entryName->id) }}" class="hidden">@csrf</form>
        <form id="deleteName{{ $entryName->id }}" method="POST" action="{{ route('cash-book-entry-names.destroy', $entryName->id) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
</div>
<script>
document.getElementById('nameSearch').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('.name-row').forEach(r => r.style.display = !q || r.dataset.search.includes(q) ? '' : 'none');
});
</script>
@endsection
