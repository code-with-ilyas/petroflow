@extends('layouts.dashboard')

@section('title', 'Employees & Roles — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Employees, Roles &amp; Station Assignments</h2>
            <p class="text-xs sm:text-sm text-slate-500">Create custom roles, assign exact module permissions, and bind employees to authorized stations.</p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            @if (($simpleMode ?? 'index') !== 'index')
                <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">Back</a>
            @else
                @can('employees.manage')
                    <a href="{{ route('employees.create') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold">+ Add Employee</a>
                    <a href="{{ route('employees.roles.create') }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-900 text-white text-xs font-bold">+ Create New Role</a>
                @endcan
            @endif
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                <x-icon name="shield" class="w-4 h-4" />
                Business Owner has full access
            </span>
        </div>
    </div>

    {{-- Register Employee --}}
    @if (($simpleMode ?? 'index') === 'create')
    @can('employees.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Register Employee</h3>
            <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data" class="pf-entry-form grid sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs" data-pf-mode="create">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Full Name" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="Email Address" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Password</label>
                    <input type="password" name="password" required placeholder="Min 8 characters" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Role (Permission Profile)</label>
                    <select name="role" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($assignableRoles as $roleName)
                            <option value="{{ $roleName }}" @selected(old('role') === $roleName)>{{ $roleName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Authorized Station(s) <span class="font-normal text-slate-400">(Ctrl+Click for multiple)</span></label>
                    <select name="station_ids[]" multiple required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}" selected>{{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Profile Image (Optional)</label>
                    <input type="file" name="profile_photo" accept="image/*" class="w-full text-xs text-slate-600 py-1.5">
                </div>
                <button type="submit" class="sm:col-span-2 lg:col-span-3 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold">+ Add Employee</button>
            </form>
        </div>
    @endcan
    @endif

    @if (($simpleMode ?? 'index') === 'index')
    {{-- Roles & Permissions Management --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-navy-800">Roles &amp; Module Permissions</h3>
                <p class="text-xs text-slate-500">Employees only get the permissions checked for their role — never full owner access unless granted.</p>
            </div>
            @can('employees.manage')
                <a href="{{ route('employees.roles.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-900 text-white text-xs font-bold self-start sm:self-auto">
                    + Create New Role
                </a>
            @endcan
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach ($roles as $role)
                @php
                    $rolePerms = $role->permissions->pluck('name')->all();
                    $isBuiltIn = in_array($role->name, $builtInRoles, true);
                @endphp
                <div class="rounded-xl border border-slate-200 p-4 flex flex-col justify-between bg-slate-50/60">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-extrabold text-sm text-navy-800">{{ $role->name }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $role->tenant_users_count ?? 0 }} employee(s) &middot; {{ count($rolePerms) }} permission(s)
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isBuiltIn ? 'bg-slate-200 text-slate-700' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $isBuiltIn ? 'Built-in' : 'Custom' }}
                            </span>
                        </div>
                        <div class="mt-2.5 flex flex-wrap gap-1">
                            @forelse (array_slice($rolePerms, 0, 5) as $perm)
                                <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[10px] font-semibold text-slate-600">{{ $perm }}</span>
                            @empty
                                <span class="text-[11px] text-amber-600 font-semibold">No permissions assigned</span>
                            @endforelse
                            @if (count($rolePerms) > 5)
                                <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[10px] font-bold text-navy-800">+{{ count($rolePerms) - 5 }} more</span>
                            @endif
                        </div>
                    </div>

                    @can('employees.manage')
                        <div class="mt-3 pt-3 border-t border-slate-200/80 flex items-center justify-between gap-2">
                            <a href="{{ route('employees.roles.edit', $role) }}"
                                class="flex-1 text-center px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-xs font-bold text-navy-800">
                                Manage Permissions
                            </a>
                            @if (! $isBuiltIn)
                                <form method="POST" action="{{ route('employees.roles.destroy', $role) }}" onsubmit="return confirm('Delete custom role {{ $role->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete">
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
    </div>

    {{-- Mobile: Design 1 Employees cards picture same-to-same --}}
    <section class="pf-mobile" data-pf-list>
        @include('partials.mobile-list-head', ['title' => 'Employees', 'subtitle' => 'Staff list', 'chips' => [['all', 'All'], ['active', 'Active'], ['inactive', 'Inactive']]])
        <div class="pf-cards" data-pf-cards>
            @forelse ($employees as $emp)
                @php $empRoleMobile = $emp->getRoleNames()->first() ?? 'No Role'; $empProtectedMobile = $emp->hasAnyRole(['Super Admin', 'Business Owner']); @endphp
                <x-mobile-card :title="$emp->name" :subtitle="$empRoleMobile . ' • ' . $emp->email . ' • ' . ($emp->stations->pluck('name')->implode(', ') ?: 'All Tenant Stations')" :amount="$emp->is_active ? 'Active' : 'Inactive'" :pill="$emp->is_active ? 'On Duty' : 'Off'" :pill-type="$emp->is_active ? 'green' : 'grey'" :status="$emp->is_active ? 'active' : 'inactive'">
                    @if ($emp->id !== auth()->id())
                        @if (! $empProtectedMobile)
                            <a class="pf-act pf-act-blue" href="{{ route('employees.edit', $emp) }}">Edit</a>
                        @endif
                        <form class="pf-act-form" method="POST" action="{{ route('employees.toggle', $emp) }}">
                            @csrf
                            <button type="submit" class="pf-act pf-act-orange">{{ $emp->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    @endif
                </x-mobile-card>
            @empty
                <div class="pf-empty">No employees yet.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $employees->links() }}</div>
    </section>

    {{-- Staff Directory --}}
    <div class="pf-desktop-only bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
        <h3 class="text-base font-extrabold text-navy-800 mb-3">Staff Directory</h3>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 text-xs">
                    <th class="pb-2 font-bold w-10">S.No</th>
                    <th class="pb-2 font-bold">Employee</th>
                    <th class="pb-2 font-bold">Role</th>
                    <th class="pb-2 font-bold">Assigned Stations</th>
                    <th class="pb-2 font-bold">Status</th>
                    <th class="pb-2 font-bold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($employees as $emp)
                    @php
                        $empRole = $emp->getRoleNames()->first() ?? 'No Role';
                        $isProtectedUser = $emp->hasAnyRole(['Super Admin', 'Business Owner']);
                        $empStationIds = $emp->stations->pluck('id')->all();
                    @endphp
                    <tr>
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $employees->firstItem() + $loop->index }}</td>
                        <td class="py-2.5">
                            <div class="font-bold text-navy-800">{{ $emp->name }}</div>
                            <div class="text-xs text-slate-500">{{ $emp->email }}</div>
                        </td>
                        <td class="py-2.5">
                            <span class="font-semibold text-navy-800">{{ $empRole }}</span>
                            @if ($isProtectedUser)
                                <span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Full Access</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-xs text-slate-600">{{ $emp->stations->pluck('name')->implode(', ') ?: 'All Tenant Stations' }}</td>
                        <td class="py-2.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $emp->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                {{ $emp->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="py-2.5 text-right">
                            @if ($emp->id !== auth()->id())
                                <div class="action-row">
                                    @if (! $isProtectedUser)
                                        <a href="{{ route('employees.edit', $emp) }}" class="btn-action btn-edit">
                                            Edit Role / Stations
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('employees.toggle', $emp) }}">
                                        @csrf
                                        <button type="submit" class="btn-action {{ $emp->is_active ? 'btn-deactivate' : 'btn-activate' }}">{{ $emp->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $employees->links() }}</div>
    </div>

    @endif

    {{-- Edit Employee (separate page; modal form fields) --}}
    @if (($simpleMode ?? 'index') === 'edit' && $editRecord)
        @php
            $editRole = old('role', $editRecord->getRoleNames()->first());
            $editStationIds = array_map('intval', old('station_ids', $editRecord->stations->pluck('id')->all()));
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 max-w-2xl">
            <h3 class="text-base font-extrabold text-navy-800 mb-1">Update: {{ $editRecord->name }}</h3>
            <p class="text-xs text-slate-500 mb-4">Update Employee Assignment — role aur authorized station(s) change karen.</p>
            <form method="POST" action="{{ route('employees.update', $editRecord) }}" class="pf-entry-form space-y-3 text-xs" data-pf-mode="edit">
                @csrf
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Full Name</label>
                        <input type="text" value="{{ $editRecord->name }}" disabled class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Email Address</label>
                        <input type="email" value="{{ $editRecord->email }}" disabled class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-500">
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Assigned Role</label>
                    <select name="role" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($assignableRoles as $roleName)
                            <option value="{{ $roleName }}" @selected($editRole === $roleName)>{{ $roleName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Authorized Station(s)</label>
                    <select name="station_ids[]" multiple required class="w-full px-3 py-2 rounded-xl border border-slate-300 min-h-[100px]">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}" @selected(in_array((int) $st->id, $editStationIds, true))>{{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">Cancel</a>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 font-bold text-white">Save Changes</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Create Role / Edit Role Permissions (separate page; modal form fields) --}}
    @if (in_array($simpleMode ?? 'index', ['role-create', 'role-edit'], true))
        @php
            $isRoleEdit = ($simpleMode ?? 'index') === 'role-edit' && $editRecord;
            $selectedPerms = old('permissions', $isRoleEdit ? $editRecord->permissions->pluck('name')->all() : []);
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800">{{ $isRoleEdit ? 'Permissions: ' . $editRecord->name : 'Create New Role' }}</h3>
            <p class="text-xs text-slate-500 mb-4">{{ $isRoleEdit ? 'Check or uncheck permissions for this role. Changes apply immediately.' : 'Define a new role and pick only the permissions it needs.' }}</p>
            <form method="POST" action="{{ $isRoleEdit ? route('employees.roles.permissions', $editRecord) : route('employees.roles.store') }}" class="space-y-4 pf-entry-form" data-pf-mode="{{ $isRoleEdit ? 'edit' : 'create' }}">
                @csrf
                @if (! $isRoleEdit)
                    <div>
                        <label class="block text-xs font-bold text-navy-800 mb-1">Role Name</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Shift Supervisor, Night Cashier, Fuel Attendant" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                @endif
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-navy-800">Module Permissions</span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleAllRolePerms(true)" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-[11px] font-bold text-emerald-700">Select All</button>
                        <button type="button" onclick="toggleAllRolePerms(false)" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700">Clear All</button>
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach ($permissionGroups as $groupName => $perms)
                        <div class="rounded-xl border border-slate-200 p-3 bg-slate-50/70">
                            <div class="text-xs font-extrabold text-navy-800 mb-2">{{ $groupName }}</div>
                            <div class="space-y-1.5">
                                @foreach ($perms as $permKey => $permLabel)
                                    <label class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="permissions[]" value="{{ $permKey }}" @checked(in_array($permKey, $selectedPerms, true)) class="role-perm-checkbox mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        <span>
                                            <span class="font-semibold">{{ $permLabel }}</span>
                                            <span class="block text-[10px] text-slate-400">{{ $permKey }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                    <a href="{{ route('employees.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">Cancel</a>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-xs font-bold text-white">{{ $isRoleEdit ? 'Update Permissions' : 'Create Role' }}</button>
                </div>
            </form>
        </div>
        <script>
            function toggleAllRolePerms(checked) {
                document.querySelectorAll('.role-perm-checkbox').forEach(cb => { cb.checked = checked; });
            }
        </script>
    @endif
@endsection
