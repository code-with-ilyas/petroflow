<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TenantManagementController extends Controller
{
    public function index(string $simpleMode = 'index', $editRecord = null): View
    {
        $tenants = Tenant::with(['latestSubscription', 'stations'])
            ->latest()
            ->paginate(100);

        return view('admin.tenants.index', compact('tenants', 'simpleMode', 'editRecord'));
    }

    public function create(): View
    {
        return $this->index('create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:tenants,email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'pump_mode' => ['required', 'in:single,multiple'],
            'station_limit' => ['nullable', 'integer', 'min:1', 'max:500'],
            'station_name' => ['required', 'string', 'max:255'],
            'station_code' => ['required', 'string', 'max:50'],
            'billing_type' => ['required', 'in:lifetime,expiring'],
            'plan_amount' => ['nullable', 'numeric', 'min:0'],
            'password' => ['required', 'string', 'min:8'],
            'has_petrol' => ['nullable', 'boolean'],
            'has_diesel' => ['nullable', 'boolean'],
            'has_cng' => ['nullable', 'boolean'],
            'has_lubricants' => ['nullable', 'boolean'],
            'has_hobc' => ['nullable', 'boolean'],
            'profile_photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $photoPath = null;
        if ($request->hasFile('profile_photo')) {
            $uploadDir = public_path('uploads/avatars');
            File::ensureDirectoryExists($uploadDir);
            $file = $request->file('profile_photo');
            $filename = 'owner-' . time() . '-' . Str::random(4) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $photoPath = 'uploads/avatars/' . $filename;
        }

        DB::transaction(function () use ($validated, $request, $photoPath) {
            $stationLimit = $validated['pump_mode'] === 'single'
                ? 1
                : ($validated['station_limit'] ?? null);

            $tenant = Tenant::create([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name']) . '-' . Str::random(4),
                'owner_name' => $validated['owner_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'pump_mode' => $validated['pump_mode'],
                'station_limit' => $stationLimit,
                'status' => 'active',
            ]);

            $station = Station::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['station_name'],
                'code' => strtoupper($validated['station_code']),
                'is_active' => true,
                'has_petrol' => $request->boolean('has_petrol', true),
                'has_diesel' => $request->boolean('has_diesel', false),
                'has_cng' => $request->boolean('has_cng', false),
                'has_lubricants' => $request->boolean('has_lubricants', false),
                'has_hobc' => $request->boolean('has_hobc', false),
            ]);

            $owner = User::create([
                'tenant_id' => $tenant->id,
                'current_station_id' => $station->id,
                'name' => $validated['owner_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'profile_photo' => $photoPath,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);
            $owner->assignRole('Business Owner');
            $owner->stations()->attach($station->id, ['is_primary' => true]);

            $isLifetime = $validated['billing_type'] === 'lifetime';
            $expiresAt = $isLifetime ? null : now()->addYear();
            $graceEndsAt = $isLifetime ? null : $expiresAt->copy()->addDays(7);

            Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_name' => $isLifetime ? 'Lifetime Plan' : 'Annual Plan',
                'billing_type' => $validated['billing_type'],
                'amount' => $validated['plan_amount'] ?? 0,
                'starts_at' => now(),
                'expires_at' => $expiresAt,
                'grace_ends_at' => $graceEndsAt,
                'status' => 'active',
            ]);

            AuditLog::create([
                'tenant_id' => $tenant->id,
                'station_id' => $station->id,
                'user_id' => $request->user()->id,
                'action' => 'tenant.created',
                'model_type' => Tenant::class,
                'model_id' => $tenant->id,
                'new_values' => ['pump_mode' => $tenant->pump_mode, 'station_limit' => $tenant->station_limit],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('admin.tenants.index')->with('status', 'Client tenant, initial station, and owner account created successfully.');
    }

    public function toggleStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $oldStatus = $tenant->status;
        $tenant->status = $tenant->isActive() ? 'suspended' : 'active';
        $tenant->save();

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id,
            'action' => 'tenant.status_changed',
            'model_type' => Tenant::class,
            'model_id' => $tenant->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $tenant->status],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', "{$tenant->name} is now {$tenant->status}.");
    }

    /**
     * Delete a client account so extra accounts no longer show on the
     * Super Admin page. The tenant is soft-deleted (data stays in the
     * database and can be restored if deleted by mistake) and all of
     * its users are deactivated so nobody from that account can log in.
     */
    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        if ((int) $request->user()->tenant_id === (int) $tenant->id
            || $tenant->users()->role('Super Admin')->exists()) {
            return back()->withErrors([
                'tenant' => 'Ye account delete nahi ho sakta — ye Super Admin ka apna account hai.',
            ]);
        }

        $name = $tenant->name;

        DB::transaction(function () use ($request, $tenant) {
            $tenant->users()->update(['is_active' => false]);
            $tenant->status = 'suspended';
            $tenant->save();
            $tenant->delete();

            AuditLog::create([
                'tenant_id' => $tenant->id,
                'user_id' => $request->user()->id,
                'action' => 'tenant.deleted',
                'model_type' => Tenant::class,
                'model_id' => $tenant->id,
                'old_values' => ['name' => $tenant->name, 'email' => $tenant->email],
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('status', "Account '{$name}' delete ho gaya — ab ye page par nazar nahi ayega aur is ke users login nahi kar sakenge.");
    }

    public function updateLimit(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'pump_mode' => ['required', 'in:single,multiple'],
            'station_limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $tenant->pump_mode = $validated['pump_mode'];
        $tenant->station_limit = $validated['pump_mode'] === 'single'
            ? 1
            : ($validated['station_limit'] ?? null);
        $tenant->save();

        return back()->with('status', "Updated station limit for {$tenant->name}.");
    }

    public function renewSubscription(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'billing_type' => ['required', 'in:lifetime,expiring'],
            'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $sub = $tenant->latestSubscription ?? new Subscription(['tenant_id' => $tenant->id]);
        $sub->billing_type = $validated['billing_type'];
        $sub->status = 'active';
        $sub->starts_at = $sub->starts_at ?? now();

        if ($validated['billing_type'] === 'lifetime') {
            $sub->plan_name = 'Lifetime Plan';
            $sub->expires_at = null;
            $sub->grace_ends_at = null;
        } else {
            $days = (int) ($validated['days'] ?? 365);
            $sub->plan_name = 'Extended Plan';
            $sub->expires_at = now()->addDays($days);
            $sub->grace_ends_at = $sub->expires_at->copy()->addDays(7);
        }

        $sub->save();

        return back()->with('status', "Subscription updated for {$tenant->name}.");
    }

    /** Super Admin edits the client's selected types; visibility follows. */
    public function updateTypes(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->validate([
            'has_petrol' => ['nullable', 'boolean'],
            'has_diesel' => ['nullable', 'boolean'],
            'has_cng' => ['nullable', 'boolean'],
            'has_lubricants' => ['nullable', 'boolean'],
            'has_hobc' => ['nullable', 'boolean'],
        ]);

        $tenant->stations()->update([
            'has_petrol' => $request->boolean('has_petrol'),
            'has_diesel' => $request->boolean('has_diesel'),
            'has_cng' => $request->boolean('has_cng'),
            'has_lubricants' => $request->boolean('has_lubricants'),
            'has_hobc' => $request->boolean('has_hobc'),
        ]);

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id,
            'action' => 'tenant.types_updated',
            'model_type' => Tenant::class,
            'model_id' => $tenant->id,
            'new_values' => ['types' => $tenant->fresh()->fuelTypes()],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', "Selected types updated for {$tenant->name}. Only selected sections will show in their software.");
    }

    public function storeStation(Request $request, Tenant $tenant): RedirectResponse
    {
        if (! $tenant->canAddStation()) {
            return back()->with('limit_modal', [
                'title' => 'Station Limit Reached',
                'message' => "{$tenant->name} has reached its assigned station limit. Increase the limit to add more stations.",
                'details' => [
                    'Client' => $tenant->name,
                    'Mode' => ucfirst($tenant->pump_mode) . ' Pump',
                    'Stations Used' => $tenant->stations()->count() . ' / ' . ($tenant->station_limit ?? 'Unlimited'),
                ],
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $types = $tenant->fuelTypes();
        $station = Station::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'city' => $validated['city'] ?? null,
            'is_active' => true,
            'has_petrol' => in_array('petrol', $types, true),
            'has_diesel' => in_array('diesel', $types, true),
            'has_cng' => in_array('cng', $types, true),
            'has_lubricants' => in_array('lubricants', $types, true),
            'has_hobc' => in_array('hobc', $types, true),
        ]);

        $owner = $tenant->users()->role('Business Owner')->first();
        if ($owner) {
            $owner->stations()->syncWithoutDetaching([$station->id => ['is_primary' => false]]);
        }

        return back()->with('status', "Station '{$station->name}' assigned to {$tenant->name}.");
    }
}
