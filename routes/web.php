<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EntryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShortLinkController;
use App\Http\Controllers\Admin\SiteKitController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\ShortLinkRedirectController;
use App\Http\Middleware\EnsureCmsNotInstalled;
use Illuminate\Support\Facades\Route;

Route::middleware([EnsureCmsNotInstalled::class])->group(function (): void {
    Route::get('/install', [InstallController::class, 'welcome'])->name('install.show');
    Route::post('/install/requirements', [InstallController::class, 'requirements'])
        ->middleware('throttle:20,1')
        ->name('install.requirements');
    Route::get('/install/database', [InstallController::class, 'databaseForm'])->name('install.database.show');
    Route::post('/install/database', [InstallController::class, 'databaseStore'])
        ->middleware('throttle:20,1')
        ->name('install.database.store');
    Route::post('/install/database/create', [InstallController::class, 'createDatabase'])
        ->middleware('throttle:20,1')
        ->name('install.database.create');
    Route::get('/install/site', [InstallController::class, 'site'])->name('install.site');
    Route::post('/install/run', [InstallController::class, 'run'])
        ->middleware('throttle:20,1')
        ->name('install.run');
});

Route::get('/install/complete', [InstallController::class, 'complete'])->name('install.complete');

Route::get('/', [FrontendController::class, 'home'])->name('home');
Route::get('/layanan', [FrontendController::class, 'services'])->name('services.index');
Route::get('/layanan/{slug}', [FrontendController::class, 'service'])->name('services.show');
Route::get('/dokter', [FrontendController::class, 'doctors'])->name('doctors.index');
Route::get('/dokter/{slug}', [FrontendController::class, 'doctor'])->name('doctors.show');
Route::get('/alur-pendaftaran', [FrontendController::class, 'registration'])->name('registration.index');
Route::get('/karir-mitra', [FrontendController::class, 'careersPartners'])->name('careers-partners.index');
Route::get('/tentang', [FrontendController::class, 'about'])->name('about.index');
Route::post('/hubungi', [FrontendController::class, 'submitContact'])
    ->middleware('throttle:10,1')
    ->name('contact.submit');
Route::get('/blog', [FrontendController::class, 'blog'])->name('blog.index');
Route::get('/blog/{slug}', [FrontendController::class, 'post'])->name('blog.show');
Route::get('/search', [FrontendController::class, 'search'])->name('search');
Route::get('/sitemap.xml', [FrontendController::class, 'sitemap'])->name('sitemap');
Route::get('/s/{code}', ShortLinkRedirectController::class)->where('code', '[A-Za-z0-9_-]+')->name('short-links.redirect');
Route::get('/robots.txt', [FrontendController::class, 'robots'])->name('robots');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::put('/dashboard/preferences', [DashboardController::class, 'updatePreferences'])
        ->name('dashboard.preferences.update');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');

        Route::get('entries/trash', [EntryController::class, 'trash'])->name('entries.trash');
        Route::post('entries/{entry}/restore', [EntryController::class, 'restore'])->withTrashed()->name('entries.restore');
        Route::delete('entries/{entry}/force-delete', [EntryController::class, 'forceDelete'])->withTrashed()->name('entries.force-delete');
        Route::put('entries/{entry}/autosave', [EntryController::class, 'autosave'])->name('entries.autosave');
        Route::get('entries/load-media', [EntryController::class, 'loadMedia'])->name('entries.load-media');
        Route::get('entries/{entry}/preview', [FrontendController::class, 'preview'])->name('entries.preview');
        Route::post('entries/{entry}/revisions/{revision}/restore', [EntryController::class, 'restoreRevision'])->name('entries.revisions.restore');
        Route::resource('entries', EntryController::class)->except(['show']);
        Route::post('seo/analyze', [SeoController::class, 'analyze'])->name('seo.analyze');

        Route::get('taxonomies', [TaxonomyController::class, 'index'])->name('taxonomies.index');
        Route::post('taxonomies/terms', [TaxonomyController::class, 'store'])->name('taxonomies.terms.store');
        Route::delete('taxonomies/terms/{term}', [TaxonomyController::class, 'destroy'])->name('taxonomies.terms.destroy');

        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::resource('menus', MenuController::class)->except(['show']);
        Route::post('menus/{menu}/items', [MenuController::class, 'storeItem'])->name('menus.items.store');
        Route::put('menus/{menu}/items/reorder', [MenuController::class, 'reorder'])->name('menus.items.reorder');
        Route::put('menus/{menu}/items/{item}', [MenuController::class, 'updateItem'])->name('menus.items.update');
        Route::delete('menus/{menu}/items/{item}', [MenuController::class, 'destroyItem'])->name('menus.items.destroy');

        Route::get('redirects', [RedirectController::class, 'index'])->name('redirects.index');
        Route::post('redirects', [RedirectController::class, 'store'])->name('redirects.store');
        Route::put('redirects/{redirect}', [RedirectController::class, 'update'])->name('redirects.update');
        Route::delete('redirects/{redirect}', [RedirectController::class, 'destroy'])->name('redirects.destroy');

        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('site-kit', [SiteKitController::class, 'index'])->name('site-kit.index');
        Route::put('site-kit', [SiteKitController::class, 'update'])->name('site-kit.update');

        Route::get('short-links', [ShortLinkController::class, 'index'])->name('short-links.index');
        Route::post('short-links', [ShortLinkController::class, 'store'])->name('short-links.store');
        Route::put('short-links/{shortLink}', [ShortLinkController::class, 'update'])->name('short-links.update');
        Route::delete('short-links/{shortLink}', [ShortLinkController::class, 'destroy'])->name('short-links.destroy');

        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
});

Route::get('/{slug}', [FrontendController::class, 'page'])
    ->where('slug', '^(?!admin|dashboard|login|logout|forgot-password|reset-password|two-factor-challenge|two-factor|confirm-password|email|user|sanctum|up|storage|api|sitemap\.xml|robots\.txt|install|layanan$|dokter$|alur-pendaftaran$|karir-mitra$|tentang$|hubungi$).*$')
    ->name('page.show');
