<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function index(Request $request): View
    {
        $tenants = Tenant::with(['stations', 'latestSubscription'])->orderBy('name')->get();
        $selectedTenantId = $request->filled('tenant_id') ? $request->integer('tenant_id') : null;
        $selectedTenant = $selectedTenantId ? $tenants->firstWhere('id', $selectedTenantId) : null;

        $settings = SiteSetting::allAsMap($selectedTenant?->id);

        return view('admin.settings.index', [
            'tenants' => $tenants,
            'selectedTenant' => $selectedTenant,
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenantId = $request->filled('tenant_id') ? $request->integer('tenant_id') : null;
        if ($tenantId) {
            Tenant::findOrFail($tenantId);
        }

        $textKeys = [
            'brand_name', 'brand_accent', 'brand_tagline',
            'hero_badge', 'hero_title', 'hero_subtitle',
            'hero_card1_label', 'hero_card1_value', 'hero_card2_label', 'hero_card2_value',
            'stat1_val', 'stat1_label', 'stat2_val', 'stat2_label', 'stat3_val', 'stat3_label',
            'stations_eyebrow', 'stations_heading',
            'card1_badge', 'card1_title', 'card1_desc',
            'card2_badge', 'card2_title', 'card2_desc',
            'card3_badge', 'card3_title', 'card3_desc',
            'preview_eyebrow', 'preview_heading', 'preview_subtitle',
            'modules_eyebrow', 'modules_heading',
            'plans_eyebrow', 'plans_heading',
            'plan_single_badge', 'plan_single_title', 'plan_single_desc',
            'plan_multi_badge', 'plan_multi_title', 'plan_multi_desc',
            'sidebar_card_title', 'sidebar_card_highlight', 'sidebar_card_subtitle',
            'footer_desc', 'support_email', 'support_phone', 'footer_title', 'app_version', 'system_status',
        ];

        $rules = [
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'brand_name' => ['required', 'string', 'max:50'],
            'support_email' => ['required', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:30'],
            'logo_file' => ['nullable', 'image', 'max:2048'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg', 'max:1024'],
            'hero_image_file' => ['nullable', 'image', 'max:4096'],
            'card1_image_file' => ['nullable', 'image', 'max:4096'],
            'card2_image_file' => ['nullable', 'image', 'max:4096'],
            'card3_image_file' => ['nullable', 'image', 'max:4096'],
            'sidebar_card_image_file' => ['nullable', 'image', 'max:4096'],
            'custom_sections' => ['nullable', 'array'],
        ];

        foreach ($textKeys as $key) {
            if (! isset($rules[$key])) {
                $rules[$key] = ['nullable', 'string', 'max:500'];
            }
        }

        $validated = $request->validate($rules);

        $pairs = [];
        foreach ($textKeys as $key) {
            $pairs[$key] = $validated[$key] ?? '';
        }

        $customSections = [];
        $sectionUploadDir = public_path('uploads/sections');
        File::ensureDirectoryExists($sectionUploadDir);

        foreach ($request->input('custom_sections', []) as $idx => $sec) {
            if (! empty(trim($sec['title'] ?? ''))) {
                $images = array_values(array_filter((array) ($sec['existing_images'] ?? [])));

                if ($request->hasFile("custom_sections.{$idx}.image_files")) {
                    foreach ($request->file("custom_sections.{$idx}.image_files") as $imgFile) {
                        if ($imgFile && $imgFile->isValid()) {
                            $prefix = ($tenantId ? "t{$tenantId}-" : 'global-') . "sec{$idx}";
                            $filename = $prefix . '-' . time() . '-' . Str::random(5) . '.' . $imgFile->getClientOriginalExtension();
                            $imgFile->move($sectionUploadDir, $filename);
                            $images[] = 'uploads/sections/' . $filename;
                        }
                    }
                }

                $customSections[] = [
                    'slug' => Str::slug($sec['title']) . '-' . ($idx + 1),
                    'nav_label' => trim($sec['nav_label'] ?? ''),
                    'badge' => trim($sec['badge'] ?? ''),
                    'title' => trim($sec['title']),
                    'desc' => trim($sec['desc'] ?? ''),
                    'btn_text' => trim($sec['btn_text'] ?? ''),
                    'btn_url' => trim($sec['btn_url'] ?? ''),
                    'images' => $images,
                ];
            }
        }
        $pairs['custom_sections'] = json_encode($customSections);

        $uploadDir = public_path('uploads');
        File::ensureDirectoryExists($uploadDir);

        $imageInputs = [
            'logo_file' => 'logo_path',
            'favicon_file' => 'favicon_path',
            'hero_image_file' => 'hero_image',
            'card1_image_file' => 'card1_image',
            'card2_image_file' => 'card2_image',
            'card3_image_file' => 'card3_image',
            'sidebar_card_image_file' => 'sidebar_card_image',
        ];

        $existing = SiteSetting::allAsMap($tenantId);

        foreach ($imageInputs as $inputName => $settingKey) {
            if ($request->hasFile($inputName)) {
                $file = $request->file($inputName);
                $prefix = ($tenantId ? "t{$tenantId}-" : 'global-') . $settingKey;
                $filename = $prefix . '-' . time() . '-' . Str::random(4) . '.' . strtolower($file->getClientOriginalExtension());
                $this->storeUploadedFile($file, $uploadDir, $filename);
                $pairs[$settingKey] = 'uploads/' . $filename;

                // Remove the replaced file so old branding does not pile up.
                $oldPath = $existing[$settingKey] ?? null;
                if ($oldPath && $oldPath !== $pairs[$settingKey] && File::exists(public_path($oldPath))) {
                    File::delete(public_path($oldPath));
                }
            }
        }

        if ($request->boolean('reset_logo')) {
            $pairs['logo_path'] = null;
        }

        if ($request->boolean('reset_favicon')) {
            $pairs['favicon_path'] = null;
        }

        SiteSetting::setMany($pairs, $tenantId);

        $targetLabel = $tenantId ? Tenant::find($tenantId)?->name : 'Global Default';

        return redirect()
            ->route('admin.settings.index', $tenantId ? ['tenant_id' => $tenantId] : [])
            ->with('status', "Home Page & Brand settings saved for: {$targetLabel}.");
    }

    /**
     * Move an uploaded branding file into public/uploads.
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
