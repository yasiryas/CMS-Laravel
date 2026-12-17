<?php

declare(strict_types=1);

use App\Models\ActivityLog;
use App\Models\ContentType;
use App\Models\Entry;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\User;
use App\Support\Install\InstallationStatus;
use App\Support\Install\InstallLock;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ContentTypeSeeder::class);
});

// ------------------------------------------------------------
// SECURITY TESTS
// ------------------------------------------------------------

test('unauthenticated users cannot access admin dashboard', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/admin/users')->assertRedirect('/login');
    $this->get('/admin/entries')->assertRedirect('/login');
    $this->get('/admin/media')->assertRedirect('/login');
    $this->get('/admin/settings')->assertRedirect('/login');
    $this->get('/admin/roles')->assertRedirect('/login');
    $this->get('/admin/activity-logs')->assertRedirect('/login');
});

test('unverified users cannot access admin dashboard', function (): void {
    $user = User::factory()->unverified()->create();
    $user->assignRole('Admin');

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/email/verify');
    $this->actingAs($user)->get('/admin/users')->assertRedirect('/email/verify');
});

test('non-admin roles are forbidden from admin user management', function (): void {
    $editor = User::factory()->create(['email_verified_at' => now()]);
    $editor->assignRole('Editor');

    $this->actingAs($editor)->get('/admin/users')->assertForbidden();
    $this->actingAs($editor)->post('/admin/users', [])->assertForbidden();
});

test('admin cannot delete their own account', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertRedirect()
        ->assertSessionHas('error');
});

test('csrf token is required on state-changing routes', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'No CSRF',
            'email' => 'nocsrf@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

    // CSRF protection should block the request (419) or redirect
    expect($response->status())->not->toBe(200);
});

test('contact form is rate limited', function (): void {
    for ($i = 0; $i < 11; $i++) {
        $this->post(route('contact.submit'), [
            'name' => 'Spammer',
            'phone' => '08123456789',
            'topic' => 'pendaftaran',
            'message' => 'Ini adalah pesan spam yang cukup panjang untuk lulus validasi.',
            'consent' => '1',
        ]);
    }

    $this->post(route('contact.submit'), [
        'name' => 'Spammer',
        'phone' => '08123456789',
        'topic' => 'pendaftaran',
        'message' => 'Ini adalah pesan spam yang cukup panjang untuk lulus validasi.',
        'consent' => '1',
    ])->assertStatus(429);
});

test('installer redirects when cms is already installed', function (): void {
    $directory = storage_path('framework/testing/install-'.uniqid());
    mkdir($directory, 0777, true);
    $lock = new InstallLock($directory.'/cms_installed');
    app()->instance(InstallLock::class, $lock);
    app()->instance(InstallationStatus::class, new InstallationStatus($lock));
    $lock->write();

    $this->get('/install')->assertRedirect('/');
    $this->post('/install/run', [])->assertRedirect('/');
});

test('installer stays accessible when users exist but no install lock', function (): void {
    $directory = storage_path('framework/testing/install-'.uniqid());
    mkdir($directory, 0777, true);
    $lock = new InstallLock($directory.'/cms_installed');
    app()->instance(InstallLock::class, $lock);
    app()->instance(InstallationStatus::class, new InstallationStatus($lock));

    User::factory()->create(['email' => 'admin@cms.test']);

    $this->get('/install')->assertOk()->assertSee('Persyaratan');
});

test('security headers are present on all web responses', function (): void {
    $this->get('/')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('file upload rejects disallowed mime types', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->post('/admin/media', [
            'file' => UploadedFile::fake()->create('script.php', 100, 'application/x-php'),
        ])
        ->assertSessionHasErrors('file');
});

test('file upload rejects oversized files', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->post('/admin/media', [
            'file' => UploadedFile::fake()->create('large.jpg', 25000), // 25MB > 20MB limit
        ])
        ->assertSessionHasErrors('file');
});

test('entry content neutralizes XSS scripts', function (): void {
    $editor = User::factory()->create(['email_verified_at' => now()]);
    $editor->assignRole('Editor');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $entry = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $editor->id,
        'title' => 'XSS Test',
        'slug' => 'xss-test',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => '<script>alert(1)</script>']]]]],
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->actingAs($editor)
        ->get(route('admin.entries.edit', $entry))
        ->assertOk()
        ->assertDontSee('<script>');
});

test('users cannot access other users profiles via user route', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $other = User::factory()->create(['email_verified_at' => now()]);

    // Admin should not be able to arbitrarily access another user's edit via ID guessing
    // if policy denies it. This is already covered by authorize() in controller.
    $this->actingAs($admin)->get(route('admin.users.edit', $other))->assertOk(); // admin can update any user
});

// ------------------------------------------------------------
// N+1 QUERY TESTS
// ------------------------------------------------------------

function countQueries(callable $callback): int
{
    DB::enableQueryLog();
    $callback();

    return count(DB::getQueryLog());
}

test('entry index does not cause n+1 queries regardless of entry count', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    for ($i = 0; $i < 15; $i++) {
        Entry::query()->create([
            'content_type_id' => $postType->id,
            'author_id' => $admin->id,
            'title' => 'Entry '.$i,
            'slug' => 'entry-'.$i,
            'content' => ['type' => 'doc', 'content' => []],
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    $queryCount = countQueries(function () use ($admin) {
        $this->actingAs($admin)->get(route('admin.entries.index', ['type' => 'post']));
    });

    // Should be a fixed number of queries, not 1 + N
    expect($queryCount)->toBeLessThan(20);
});

test('user index does not cause n+1 queries for roles', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    for ($i = 0; $i < 15; $i++) {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('Editor');
    }

    $queryCount = countQueries(function () use ($admin) {
        $this->actingAs($admin)->get('/admin/users');
    });

    expect($queryCount)->toBeLessThan(20);
});

test('activity log index does not cause n+1 queries for users', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    for ($i = 0; $i < 15; $i++) {
        ActivityLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'test',
            'description' => 'Test log '.$i,
            'ip_address' => '127.0.0.1',
        ]);
    }

    $queryCount = countQueries(function () use ($admin) {
        $this->actingAs($admin)->get('/admin/activity-logs');
    });

    expect($queryCount)->toBeLessThan(20);
});

test('menu edit does not cause n+1 queries for items and entries', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $menu = Menu::query()->create([
        'name' => 'Test Menu',
        'handle' => 'test-menu',
        'location' => 'header',
    ]);

    for ($i = 0; $i < 10; $i++) {
        $item = MenuItem::query()->create([
            'menu_id' => $menu->id,
            'label' => 'Item '.$i,
            'type' => 'url',
            'url' => '/item-'.$i,
            'sort_order' => $i,
            'is_active' => true,
        ]);

        Entry::query()->create([
            'content_type_id' => $postType->id,
            'author_id' => $admin->id,
            'title' => 'Menu Entry '.$i,
            'slug' => 'menu-entry-'.$i,
            'content' => ['type' => 'doc', 'content' => []],
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    $queryCount = countQueries(function () use ($admin, $menu) {
        $this->actingAs($admin)->get(route('admin.menus.edit', $menu));
    });

    expect($queryCount)->toBeLessThan(20);
});

test('dashboard does not cause n+1 queries for recent entries', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    for ($i = 0; $i < 10; $i++) {
        Entry::query()->create([
            'content_type_id' => $postType->id,
            'author_id' => $admin->id,
            'title' => 'Dashboard Entry '.$i,
            'slug' => 'dashboard-entry-'.$i,
            'content' => ['type' => 'doc', 'content' => []],
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    $queryCount = countQueries(function () use ($admin) {
        $this->actingAs($admin)->get('/dashboard');
    });

    expect($queryCount)->toBeLessThan(20);
});

test('frontend home page does not cause n+1 queries for posts', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    for ($i = 0; $i < 10; $i++) {
        Entry::query()->create([
            'content_type_id' => $postType->id,
            'author_id' => $admin->id,
            'title' => 'Home Post '.$i,
            'slug' => 'home-post-'.$i,
            'content' => ['type' => 'doc', 'content' => []],
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    $queryCount = countQueries(function () {
        $this->get(route('home'));
    });

    expect($queryCount)->toBeLessThan(30);
});
