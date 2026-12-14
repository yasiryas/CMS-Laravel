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

class SiteKitController extends Controller
{
    public function index(): Response
    {
        $this->authorizeManage();

        $settings = [
            'google_analytics_id' => (string) Setting::getValue('google_analytics_id', ''),
            'google_tag_manager_id' => (string) Setting::getValue('google_tag_manager_id', ''),
            'google_search_console_verification' => (string) Setting::getValue('google_search_console_verification', ''),
            'meta_pixel_id' => (string) Setting::getValue('meta_pixel_id', ''),
            'google_oauth_client_id' => (string) Setting::getValue('google_oauth_client_id', ''),
            'google_oauth_client_secret' => (string) Setting::getValue('google_oauth_client_secret', ''),
        ];

        return Inertia::render('admin/site-kit/index', [
            'settings' => $settings,
            'status' => [
                'analytics' => $settings['google_analytics_id'] !== '',
                'tagManager' => $settings['google_tag_manager_id'] !== '',
                'searchConsole' => $settings['google_search_console_verification'] !== '',
                'metaPixel' => $settings['meta_pixel_id'] !== '',
                'googleOAuth' => $settings['google_oauth_client_id'] !== '' && $settings['google_oauth_client_secret'] !== '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'google_analytics_id' => ['nullable', 'string', 'max:50', 'regex:/^(G-[A-Z0-9]+)?$/'],
            'google_tag_manager_id' => ['nullable', 'string', 'max:50', 'regex:/^(GTM-[A-Z0-9]+)?$/'],
            'google_search_console_verification' => ['nullable', 'string', 'max:255'],
            'meta_pixel_id' => ['nullable', 'string', 'max:30', 'regex:/^([0-9]+)?$/'],
            'google_oauth_client_id' => ['nullable', 'string', 'max:255'],
            'google_oauth_client_secret' => ['nullable', 'string', 'max:255'],
        ], [
            'google_analytics_id.regex' => 'Format GA4 harus seperti G-XXXXXXXXXX.',
            'google_tag_manager_id.regex' => 'Format GTM harus seperti GTM-XXXXXXX.',
            'meta_pixel_id.regex' => 'Meta Pixel ID hanya boleh angka.',
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, is_string($value) ? trim($value) : $value, 'integrations');
        }

        ActivityLogger::log('updated', 'Pengaturan Site Kit diperbarui.', null, ['keys' => array_keys($validated)]);

        return back()->with('success', 'Pengaturan Site Kit disimpan.');
    }

    private function authorizeManage(): void
    {
        abort_unless(request()->user()?->can('settings.manage'), 403);
    }
}
