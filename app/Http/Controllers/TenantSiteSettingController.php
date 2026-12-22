<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Tenant (client) Site Settings — branding managed by the client inside
 * their own account: software/station display name, logo, favicon,
 * support phone/email and business address. Values are stored per tenant
 * in site_settings; anything left unset falls back to the Super Admin
 * platform default (see SiteSetting::branding()).
 */
class TenantSiteSettingController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $this->tenantOrFail($request);

        return view('settings.site', [
            'tenant' => $tenant,
            'settings' => SiteSetting::allAsMap($tenant->id),
            'branding' => SiteSetting::branding($tenant->id),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantOrFail($request);
        $tenantId = $tenant->id;

        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:50'],
            'brand_accent' => ['nullable', 'string', 'max:50'],
            'brand_tagline' => ['nullable', 'string', 'max:100'],
            'dashboard_title' => ['nullable', 'string', 'max:120'],
            'footer_tagline' => ['nullable', 'string', 'max:120'],
            'support_phone' => ['nullable', 'string', 'max:30'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'logo_file' => ['nullable', 'image', 'max:2048'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg', 'max:1024'],
            'reset_logo' => ['nullable', 'boolean'],
            'reset_favicon' => ['nullable', 'boolean'],
        ]);

        $pairs = [
            'brand_name' => trim($validated['brand_name']),
            'brand_accent' => trim($validated['brand_accent'] ?? ''),
            'brand_tagline' => trim($validated['brand_tagline'] ?? ''),
            'dashboard_title' => trim($validated['dashboard_title'] ?? ''),
            'footer_tagline' => trim($validated['footer_tagline'] ?? ''),
            'support_phone' => trim($validated['support_phone'] ?? ''),
            'support_email' => trim($validated['support_email'] ?? ''),
            'business_address' => trim($validated['business_address'] ?? ''),
        ];

        $existing = SiteSetting::allAsMap($tenantId);
        $uploadDir = public_path("uploads/tenants/{$tenantId}");

        foreach (['logo_file' => 'logo_path', 'favicon_file' => 'favicon_path'] as $inputName => $settingKey) {
            if ($request->hasFile($inputName)) {
                $file = $request->file($inputName);
                $filename = $settingKey . '-' . time() . '-' . Str::random(5) . '.' . strtolower($file->getClientOriginalExtension());
                $this->storeUploadedFile($file, $uploadDir, $filename);
                $pairs[$settingKey] = "uploads/tenants/{$tenantId}/" . $filename;

                $this->deleteBrandingFile($existing[$settingKey] ?? null, $pairs[$settingKey]);
            }
        }

        if ($request->boolean('reset_logo')) {
            $this->deleteBrandingFile($existing['logo_path'] ?? null, null);
            $pairs['logo_path'] = null;
        }

        if ($request->boolean('reset_favicon')) {
            $this->deleteBrandingFile($existing['favicon_path'] ?? null, null);
            $pairs['favicon_path'] = null;
        }

        SiteSetting::setMany($pairs, $tenantId);

        app(AuditService::class)->log($request, 'settings.updated', $tenant,
            array_intersect_key($existing, $pairs), $pairs);

        return redirect()
            ->route('site-settings.index')
            ->with('status', 'Site Settings saved. Your logo, name and favicon are now live in your account and print pages.');
    }

    private function tenantOrFail(Request $request)
    {
        $tenant = $request->user()?->tenant;

        abort_if(! $tenant, 403, 'Site Settings are available inside a client account only.');

        return $tenant;
    }

    /**
     * Delete a replaced/reset branding file. Only files under public/uploads
     * are removed, so a stored path can never delete anything outside it.
     */
    private function deleteBrandingFile(?string $oldPath, ?string $newPath): void
    {
        if (! $oldPath || $oldPath === $newPath) {
            return;
        }

        if (! Str::startsWith($oldPath, 'uploads/')) {
            return;
        }

        if (File::exists(public_path($oldPath))) {
            File::delete(public_path($oldPath));
        }
    }

    /**
     * Move an uploaded branding file into public/uploads/tenants/{id}.
     * Guards the empty Windows temp path ("Path must not be empty"): when the
     * uploaded file has no real path, fall back to copying from its pathname.
     */
    private function storeUploadedFile($file, string $uploadDir, string $filename): void
    {
        File::ensureDirectoryExists($uploadDir);

        $realPath = $file->getRealPath();
        if ($realPath && File::exists($realPath)) {
            $file->move($uploadDir, $filename);

            return;
        }

        $pathname = $file->getPathname();
        if ($pathname && File::exists($pathname)) {
            File::copy($pathname, $uploadDir . DIRECTORY_SEPARATOR . $filename);

            return;
        }

        $file->move($uploadDir, $filename);
    }
}
