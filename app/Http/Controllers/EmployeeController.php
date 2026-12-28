<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesStationScope;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EmployeeController extends Controller
{
    use ResolvesStationScope;

    private const PROTECTED_SYSTEM_ROLES = ['Super Admin', 'Business Owner'];

    private const BUILT_IN_STAFF_ROLES = ['Station Manager', 'Accountant', 'Cashier', 'Pump Operator'];

    /**
     * Grouped tenant-assignable permissions with human-readable labels.
     *
     * @return array<string, array<string, string>>
     */
    private function permissionGroups(): array
    {
        return [
            'Stations' => [
                'stations.view' => 'View Stations & Switch Branch',
                'stations.manage' => 'Manage Station Settings',
            ],
            'Sales & Customers' => [
                'sales.view' => 'View Sales, Meters & Customers',
                'sales.create' => 'Create Sales, Meter Readings & Customer Payments',
                'sales.edit' => 'Edit Sales',
                'sales.reverse' => 'Reverse / Cancel Sales',
            ],
            'Stock & Products' => [
                'stock.view' => 'View Products, Prices & Fuel Tanks',
                'stock.manage' => 'Manage Products, Prices, Tanks & Dip Readings',
            ],
            'Purchases & Suppliers' => [
                'purchases.view' => 'View Purchases & Suppliers',
                'purchases.create' => 'Create Purchases & Supplier Payments',
                'purchases.edit' => 'Edit Purchases',
            ],
            'Expenses & Finance' => [
                'expenses.view' => 'View Cash/Bank Accounts & Expenses',
                'expenses.manage' => 'Manage Accounts, Expenses & Transfers',
            ],
            'Shifts & Daily Closing' => [
                'daily_closing.view' => 'View & Submit Shifts / Daily Closings',
                'daily_closing.approve' => 'Approve Daily Closings',
            ],
            'Employees & Roles' => [
                'employees.view' => 'View Staff Directory & Roles',
                'employees.manage' => 'Manage Employees, Roles & Permissions',
            ],
            'Accounting & Reports' => [
                'accounting.view' => 'View Double-Entry Accounting',
                'accounting.manage' => 'Create & Reverse Journal Entries',
                'reports.view' => 'View Financial & Operational Reports',
                'reports.export' => 'Export Reports (CSV / PDF)',
            ],
            'Site Settings' => [
                'settings.manage' => 'Manage Site Settings (Logo, Favicon, Name)',
            ],
        ];
    }

    /**
     * Flat list of all valid tenant-assignable permission names.
     *
     * @return array<int, string>
     */
    private function allowedPermissionNames(): array
    {
        $names = [];
        foreach ($this->permissionGroups() as $group) {
            foreach (array_keys($group) as $perm) {
                $names[] = $perm;
            }
        }

        return $names;
    }

    /**
     * Ensure every defined permission exists in the database before syncing.
     *
     * @param  array<int, string>  $permissionNames
     */
    private function ensurePermissionsExist(array $permissionNames): void
    {
        foreach ($permissionNames as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }

    public function index(Request $request, string $simpleMode = 'index', $editRecord = null): View
    {
        $scope = $this->resolveStationScope($request);
        $tenantId = $request->user()->tenant_id;

        $employees = User::with(['roles', 'stations'])
            ->where('tenant_id', $tenantId)
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->latest()
            ->paginate(100, ['*'], 'employees_page')->withQueryString();

        $roles = Role::with('permissions')
            ->whereNotIn('name', self::PROTECTED_SYSTEM_ROLES)
            ->withCount(['users as tenant_users_count' => fn ($q) => $q->where('tenant_id', $tenantId)])
            ->orderBy('id')
            ->get();

        return view('employees.index', [
            'employees' => $employees,
            'stations' => $scope['stations'],
            'roles' => $roles,
            'assignableRoles' => $roles->pluck('name')->all(),
            'builtInRoles' => self::BUILT_IN_STAFF_ROLES,
            'permissionGroups' => $this->permissionGroups(),
            'simpleMode' => $simpleMode,
            'editRecord' => $editRecord,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->index($request, 'create');
    }

    public function edit(Request $request, User $employee): View
    {
        if ((int) $employee->tenant_id !== (int) $request->user()->tenant_id || $employee->hasAnyRole(self::PROTECTED_SYSTEM_ROLES)) {
            abort(403);
        }

        $employee->load(['roles', 'stations']);

        return $this->index($request, 'edit', $employee);
    }

    public function createRole(Request $request): View
    {
        return $this->index($request, 'role-create');
    }

    public function editRole(Request $request, Role $role): View
    {
        if (in_array($role->name, self::PROTECTED_SYSTEM_ROLES, true)) {
            abort(403, 'System owner and super admin roles cannot be modified.');
        }

        $role->load('permissions');

        return $this->index($request, 'role-edit', $role);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'string', 'exists:roles,name', Rule::notIn(self::PROTECTED_SYSTEM_ROLES)],
            'station_ids' => ['required', 'array', 'min:1'],
            'station_ids.*' => ['integer'],
            'password' => ['required', 'string', 'min:8'],
            'profile_photo' => ['nullable', 'image', 'max:2048'],
        ]);

        foreach ($validated['station_ids'] as $stationId) {
            $this->authorizeStationId($request, (int) $stationId);
        }

        $photoPath = null;
        if ($request->hasFile('profile_photo')) {
            $uploadDir = public_path('uploads/avatars');
            File::ensureDirectoryExists($uploadDir);
            $file = $request->file('profile_photo');
            $filename = 'emp-' . time() . '-' . Str::random(4) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $photoPath = 'uploads/avatars/' . $filename;
        }

        DB::transaction(function () use ($validated, $request, $photoPath) {
            $primaryStationId = (int) $validated['station_ids'][0];

            $employee = User::create([
                'tenant_id' => $request->user()->tenant_id,
                'current_station_id' => $primaryStationId,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'profile_photo' => $photoPath,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            $employee->assignRole($validated['role']);

            $syncData = [];
            foreach ($validated['station_ids'] as $idx => $stId) {
                $syncData[(int) $stId] = ['is_primary' => $idx === 0];
            }
            $employee->stations()->sync($syncData);
        });

        return redirect()->route('employees.index')->with('status', 'Employee account created and assigned to selected station(s).');
    }

    public function updateEmployee(Request $request, User $employee): RedirectResponse
    {
        if ((int) $employee->tenant_id !== (int) $request->user()->tenant_id || $employee->hasAnyRole(self::PROTECTED_SYSTEM_ROLES)) {
            abort(403);
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'exists:roles,name', Rule::notIn(self::PROTECTED_SYSTEM_ROLES)],
            'station_ids' => ['required', 'array', 'min:1'],
            'station_ids.*' => ['integer'],
        ]);

        $stationIds = array_map('intval', $validated['station_ids']);
        foreach ($stationIds as $stationId) {
            $this->authorizeStationId($request, $stationId);
        }

        DB::transaction(function () use ($employee, $validated, $stationIds) {
            $employee->syncRoles([$validated['role']]);

            $syncData = [];
            foreach ($stationIds as $idx => $stId) {
                $syncData[$stId] = ['is_primary' => $idx === 0];
            }
            $employee->stations()->sync($syncData);

            if (! in_array((int) $employee->current_station_id, $stationIds, true)) {
                $employee->update(['current_station_id' => $stationIds[0]]);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('employees.index')->with('status', "Updated role and station assignment for {$employee->name}.");
    }

    public function toggleStatus(Request $request, User $employee): RedirectResponse
    {
        if ((int) $employee->tenant_id !== (int) $request->user()->tenant_id || $employee->id === $request->user()->id) {
            abort(403);
        }

        $employee->update(['is_active' => ! $employee->is_active]);

        return back()->with('status', "Updated status for {$employee->name}.");
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $allowedPermissions = $this->allowedPermissionNames();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ]);

        $roleName = trim($validated['name']);
        foreach (self::PROTECTED_SYSTEM_ROLES as $reserved) {
            if (strcasecmp($roleName, $reserved) === 0) {
                return back()->withErrors(['name' => "Role name '{$reserved}' is reserved by the system."])->withInput();
            }
        }

        $selectedPermissions = $validated['permissions'] ?? [];
        $this->ensurePermissionsExist($selectedPermissions);

        $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
        $role->syncPermissions($selectedPermissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('employees.index')->with('status', "Custom role '{$roleName}' created with " . count($selectedPermissions) . ' permission(s).');
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        if (in_array($role->name, self::PROTECTED_SYSTEM_ROLES, true)) {
            abort(403, 'System owner and super admin roles cannot be modified.');
        }

        $allowedPermissions = $this->allowedPermissionNames();

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ]);

        $selectedPermissions = $validated['permissions'] ?? [];
        $this->ensurePermissionsExist($selectedPermissions);

        $role->syncPermissions($selectedPermissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('employees.index')->with('status', "Permissions updated for '{$role->name}' (" . count($selectedPermissions) . ' active).');
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if (in_array($role->name, array_merge(self::PROTECTED_SYSTEM_ROLES, self::BUILT_IN_STAFF_ROLES), true)) {
            return back()->withErrors(['role' => "Built-in role '{$role->name}' cannot be deleted."]);
        }

        if ($role->users()->count() > 0) {
            return back()->withErrors(['role' => "Cannot delete '{$role->name}' while employees are assigned to it. Reassign those employees first."]);
        }

        $roleName = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('status', "Custom role '{$roleName}' deleted.");
    }
}
