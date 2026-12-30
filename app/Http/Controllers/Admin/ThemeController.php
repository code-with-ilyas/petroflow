<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThemeController extends Controller
{
    public const THEME_KEYS = [
        'theme_primary' => '#0b2545',
        'theme_primary_dark' => '#081c36',
        'theme_primary_light' => '#10345e',
        'theme_accent' => '#00a859',
        'theme_accent_hover' => '#00914d',
        'theme_surface' => '#f4f7fa',
        'theme_card' => '#ffffff',
        'theme_table_header' => '#f8fafc',
        'theme_text' => '#0f2942',
    ];

    public function index(Request $request): View
    {
        $tenants = Tenant::with('stations')->orderBy('name')->get();
        $selectedTenantId = $request->filled('tenant_id') ? $request->integer('tenant_id') : null;
        $selectedTenant = $selectedTenantId ? $tenants->firstWhere('id', $selectedTenantId) : null;

        $savedTheme = SiteSetting::query()
            ->where('tenant_id', $selectedTenant?->id)
            ->whereIn('key', array_keys(self::THEME_KEYS))
            ->pluck('value', 'key')
            ->all();

        $theme = [];
        foreach (self::THEME_KEYS as $key => $default) {
            $theme[$key] = $savedTheme[$key] ?? $default;
        }

        return view('admin.themes.index', [
            'tenants' => $tenants,
            'selectedTenant' => $selectedTenant,
            'theme' => $theme,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenantId = $request->filled('tenant_id') ? $request->integer('tenant_id') : null;
        if ($tenantId) {
            Tenant::findOrFail($tenantId);
        }

        $rules = ['tenant_id' => ['nullable', 'integer', 'exists:tenants,id']];
        foreach (array_keys(self::THEME_KEYS) as $key) {
            $rules[$key] = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        }

        $validated = $request->validate($rules);

        $pairs = [];
        foreach (array_keys(self::THEME_KEYS) as $key) {
            $pairs[$key] = $validated[$key];
        }

        SiteSetting::setMany($pairs, $tenantId);

        $label = $tenantId ? Tenant::find($tenantId)?->name : 'Global Default';

        return redirect()
            ->route('admin.themes.index', $tenantId ? ['tenant_id' => $tenantId] : [])
            ->with('status', "Theme colors updated for: {$label}.");
    }

    public function reset(Request $request): RedirectResponse
    {
        $tenantId = $request->filled('tenant_id') ? $request->integer('tenant_id') : null;

        SiteSetting::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('key', array_keys(self::THEME_KEYS))
            ->delete();

        $label = $tenantId ? Tenant::find($tenantId)?->name : 'Global Default';

        return redirect()
            ->route('admin.themes.index', $tenantId ? ['tenant_id' => $tenantId] : [])
            ->with('status', "Theme colors reset to default for: {$label}.");
    }
}
