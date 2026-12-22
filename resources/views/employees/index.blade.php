@extends('layouts.dashboard')

@section('title', 'Employees & Roles — ' . \App\Models\SiteSetting::softwareName(auth()->user()?->tenant_id))

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-extrabold text-navy-800">Employees, Roles &amp; Station Assignments</h2>
            <p class="text-xs sm:text-sm text-slate-500">Create custom roles, assign exact module permissions, and bind employees to authorized stations.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold self-start sm:self-auto">
            <x-icon name="shield" class="w-4 h-4" />
            Business Owner has full access
        </span>
    </div>

    {{-- Register Employee --}}
    @can('employees.manage')
        <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5">
            <h3 class="text-base font-extrabold text-navy-800 mb-3">Register Employee</h3>
            <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Full Name</label>
                    <input type="text" name="name" required placeholder="Full Name" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Email Address</label>
                    <input type="email" name="email" required placeholder="Email Address" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Password</label>
                    <input type="password" name="password" required placeholder="Min 8 characters" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Role (Permission Profile)</label>
                    <select name="role" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($assignableRoles as $roleName)
                            <option value="{{ $roleName }}">{{ $roleName }}</option>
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

    {{-- Roles & Permissions Management --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-navy-800">Roles &amp; Module Permissions</h3>
                <p class="text-xs text-slate-500">Employees only get the permissions checked for their role — never full owner access unless granted.</p>
            </div>
            @can('employees.manage')
                <button type="button" onclick="openCreateRoleModal()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-navy-800 hover:bg-navy-900 text-white text-xs font-bold self-start sm:self-auto">
                    + Create New Role
                </button>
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
                            <button type="button"
                                onclick='openEditRoleModal(@json($role->id), @json($role->name), @json($rolePerms))'
                                class="flex-1 px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-xs font-bold text-navy-800">
                                Manage Permissions
                            </button>
                            @if (! $isBuiltIn)
                                <form method="POST" action="{{ route('employees.roles.destroy', $role) }}" onsubmit="return confirm('Delete custom role {{ $role->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-xs font-bold text-red-700">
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

    {{-- Staff Directory --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 card-shadow p-5 overflow-x-auto">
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
                        <td class="py-2.5 text-slate-400 font-semibold">{{ $loop->iteration }}</td>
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
                                <div class="inline-flex items-center gap-1.5">
                                    @if (! $isProtectedUser)
                                        <button type="button"
                                            onclick='openEditEmployeeModal(@json($emp->id), @json($emp->name), @json($empRole), @json($empStationIds))'
                                            class="px-3 py-1 rounded-lg bg-navy-800 hover:bg-navy-900 text-xs font-bold text-white">
                                            Edit Role / Stations
                                        </button>
                                    @endif
                                    <form method="POST" action="{{ route('employees.toggle', $emp) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-navy-800">
                                            {{ $emp->is_active ? 'Deactivate' : 'Activate' }}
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

    {{-- Create / Edit Role Permissions Modal --}}
    <div id="rolePermissionModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 id="roleModalTitle" class="text-base font-extrabold text-navy-800">Create New Role</h3>
                    <p id="roleModalSubtitle" class="text-xs text-slate-500">Select only the permissions this role should have.</p>
                </div>
                <button type="button" onclick="closeRoleModal()" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">✕</button>
            </div>

            <form id="roleModalForm" method="POST" action="{{ route('employees.roles.store') }}" class="flex-1 overflow-y-auto p-5 space-y-4">
                @csrf
                <div id="roleNameWrapper">
                    <label class="block text-xs font-bold text-navy-800 mb-1">Role Name</label>
                    <input id="roleNameInput" type="text" name="name" required placeholder="e.g. Shift Supervisor, Night Cashier, Fuel Attendant" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>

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
                                        <input type="checkbox" name="permissions[]" value="{{ $permKey }}" class="role-perm-checkbox mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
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
                    <button type="button" onclick="closeRoleModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">Cancel</button>
                    <button id="roleModalSubmitBtn" type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-xs font-bold text-white">Save Role &amp; Permissions</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Employee Role & Station Modal --}}
    <div id="editEmployeeModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-900/60 backdrop-blur-sm">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 id="empModalTitle" class="text-base font-extrabold text-navy-800">Update Employee Assignment</h3>
                <button type="button" onclick="closeEditEmployeeModal()" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">✕</button>
            </div>
            <form id="editEmployeeForm" method="POST" action="" class="p-5 space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Assigned Role</label>
                    <select id="empModalRole" name="role" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        @foreach ($assignableRoles as $roleName)
                            <option value="{{ $roleName }}">{{ $roleName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Authorized Station(s)</label>
                    <select id="empModalStations" name="station_ids[]" multiple required class="w-full px-3 py-2 rounded-xl border border-slate-300 min-h-[100px]">
                        @foreach ($stations as $st)
                            <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeEditEmployeeModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 font-bold text-slate-700">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 font-bold text-white">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const roleStoreUrl = @json(route('employees.roles.store'));
        const rolePermsUrlTemplate = @json(route('employees.roles.permissions', ['role' => '__ROLE__']));
        const employeeUpdateUrlTemplate = @json(route('employees.update', ['employee' => '__EMP__']));

        function openCreateRoleModal() {
            document.getElementById('roleModalTitle').textContent = 'Create New Role';
            document.getElementById('roleModalSubtitle').textContent = 'Define a new role and pick only the permissions it needs.';
            document.getElementById('roleModalForm').action = roleStoreUrl;
            document.getElementById('roleNameWrapper').classList.remove('hidden');
            const nameInput = document.getElementById('roleNameInput');
            nameInput.disabled = false;
            nameInput.required = true;
            nameInput.value = '';
            toggleAllRolePerms(false);
            document.getElementById('roleModalSubmitBtn').textContent = 'Create Role';
            document.getElementById('rolePermissionModal').classList.remove('hidden');
        }

        function openEditRoleModal(roleId, roleName, activePermissions) {
            document.getElementById('roleModalTitle').textContent = 'Permissions: ' + roleName;
            document.getElementById('roleModalSubtitle').textContent = 'Check or uncheck permissions for this role. Changes apply immediately.';
            document.getElementById('roleModalForm').action = rolePermsUrlTemplate.replace('__ROLE__', roleId);
            document.getElementById('roleNameWrapper').classList.add('hidden');
            const nameInput = document.getElementById('roleNameInput');
            nameInput.disabled = true;
            nameInput.required = false;

            const activeSet = new Set(activePermissions || []);
            document.querySelectorAll('.role-perm-checkbox').forEach(cb => {
                cb.checked = activeSet.has(cb.value);
            });

            document.getElementById('roleModalSubmitBtn').textContent = 'Update Permissions';
            document.getElementById('rolePermissionModal').classList.remove('hidden');
        }

        function closeRoleModal() {
            document.getElementById('rolePermissionModal').classList.add('hidden');
        }

        function toggleAllRolePerms(checked) {
            document.querySelectorAll('.role-perm-checkbox').forEach(cb => {
                cb.checked = checked;
            });
        }

        function openEditEmployeeModal(empId, empName, currentRole, stationIds) {
            document.getElementById('empModalTitle').textContent = 'Update: ' + empName;
            document.getElementById('editEmployeeForm').action = employeeUpdateUrlTemplate.replace('__EMP__', empId);
            document.getElementById('empModalRole').value = currentRole;

            const stationSet = new Set((stationIds || []).map(Number));
            Array.from(document.getElementById('empModalStations').options).forEach(opt => {
                opt.selected = stationSet.has(Number(opt.value));
            });

            document.getElementById('editEmployeeModal').classList.remove('hidden');
        }

        function closeEditEmployeeModal() {
            document.getElementById('editEmployeeModal').classList.add('hidden');
        }
    </script>
@endsection
