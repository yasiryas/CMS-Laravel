<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        $this->authorizeManage();

        return Inertia::render('admin/settings/index', [
            'settings' => [
                'site_name' => Setting::getValue('site_name', config('app.name')),
                'tagline' => Setting::getValue('tagline', ''),
                'timezone' => Setting::getValue('timezone', config('app.timezone')),
                'locale' => Setting::getValue('locale', config('app.locale')),
                'contact_email' => Setting::getValue('contact_email', ''),
                'theme_primary_color' => Setting::getValue('theme_primary_color', '#007972'),
                'theme_background_color' => Setting::getValue('theme_background_color', '#f4f9f9'),
                'theme_surface_color' => Setting::getValue('theme_surface_color', '#ffffff'),
                'theme_background_image_url' => Setting::getValue('theme_background_image_url', ''),
                'seo_separator' => Setting::getValue('seo_separator', '—'),
                'seo_twitter_handle' => Setting::getValue('seo_twitter_handle', ''),
                'seo_default_og_image' => Setting::getValue('seo_default_og_image', ''),
                'seo_organization_type' => Setting::getValue('seo_organization_type', 'MedicalOrganization'),
                'seo_enable_schema' => (bool) Setting::getValue('seo_enable_schema', true),
                'seo_enable_breadcrumbs' => (bool) Setting::getValue('seo_enable_breadcrumbs', true),
                'seo_social_profiles' => Setting::getValue('seo_social_profiles', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:64'],
            'locale' => ['required', 'string', 'max:16'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'theme_primary_color' => ['nullable', 'string', 'max:20', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
            'theme_background_color' => ['nullable', 'string', 'max:20', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
            'theme_surface_color' => ['nullable', 'string', 'max:20', 'regex:/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'],
            'theme_background_image_url' => ['nullable', 'string', 'max:2048'],
            'seo_separator' => ['nullable', 'string', 'max:10'],
            'seo_twitter_handle' => ['nullable', 'string', 'max:60'],
            'seo_default_og_image' => ['nullable', 'string', 'max:2048'],
            'seo_organization_type' => ['nullable', 'string', 'in:MedicalOrganization,Hospital,Organization,LocalBusiness'],
            'seo_enable_schema' => ['nullable', 'boolean'],
            'seo_enable_breadcrumbs' => ['nullable', 'boolean'],
            'seo_social_profiles' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, is_string($value) ? trim($value) : $value);
        }

        ActivityLogger::log('updated', 'Pengaturan diperbarui.', null, ['keys' => array_keys($validated)]);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    private function authorizeManage(): void
    {
        abort_unless(request()->user()?->can('settings.manage'), 403);
    }
}
