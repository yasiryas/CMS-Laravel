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
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        ActivityLogger::log('updated', 'Pengaturan diperbarui.', null, ['keys' => array_keys($validated)]);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    private function authorizeManage(): void
    {
        abort_unless(request()->user()?->can('settings.manage'), 403);
    }
}
