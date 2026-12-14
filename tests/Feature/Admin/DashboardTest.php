<?php

declare(strict_types=1);

use App\Models\ContentType;
use App\Models\Entry;
use App\Models\Media;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ContentTypeSeeder::class);
});

test('dashboard returns authorized CMS metrics and recent entries', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $published = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $admin->id,
        'title' => 'Terbit Lama',
        'slug' => 'terbit-lama',
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);
    $draft = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $admin->id,
        'title' => 'Draft',
        'slug' => 'draft',
        'status' => 'draft',
    ]);
    $pending = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $admin->id,
        'title' => 'Menunggu',
        'slug' => 'menunggu',
        'status' => 'pending',
    ]);
    $latest = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $admin->id,
        'title' => 'Terbaru',
        'slug' => 'terbaru',
        'status' => 'draft',
    ]);
    Entry::query()->whereKey($published->id)->update(['updated_at' => Carbon::now()->subHours(3)]);
    Entry::query()->whereKey($draft->id)->update(['updated_at' => Carbon::now()->subHours(2)]);
    Entry::query()->whereKey($pending->id)->update(['updated_at' => Carbon::now()->subHour()]);
    Entry::query()->whereKey($latest->id)->update(['updated_at' => Carbon::now()]);

    Media::factory()->count(2)->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('metrics.entriesTotal', 4)
            ->where('metrics.published', 1)
            ->where('metrics.needsAttention', 3)
            ->where('metrics.media', 2)
            ->where('recentEntries.0.title', 'Terbaru')
            ->where('recentEntries.1.title', 'Menunggu')
            ->where('recentEntries.2.title', 'Draft')
            ->where('recentEntries.3.title', 'Terbit Lama')
            ->where('permissions.entriesCreate', true)
            ->where('permissions.mediaCreate', true)
            ->where('permissions.settingsManage', true));
});

test('dashboard hides entry and media data without view permissions', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('metrics.entriesTotal', null)
            ->where('metrics.published', null)
            ->where('metrics.needsAttention', null)
            ->where('metrics.media', null)
            ->where('recentEntries', [])
            ->where('widgetOrder', [])
            ->where('visibleWidgets', [])
            ->where('availableWidgets', [])
            ->where('permissions.entriesCreate', false)
            ->where('permissions.mediaCreate', false)
            ->where('permissions.settingsManage', false));
});

test('dashboard excludes soft deleted entries', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $active = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $admin->id,
        'title' => 'Aktif',
        'slug' => 'aktif',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $deleted = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $admin->id,
        'title' => 'Terhapus',
        'slug' => 'terhapus',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $deleted->delete();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('metrics.entriesTotal', 1)
            ->where('metrics.published', 1)
            ->where('metrics.needsAttention', 0)
            ->where('recentEntries.0.id', $active->id)
            ->where('recentEntries.0.title', 'Aktif'));
});

test('dashboard preferences are saved per user', function (): void {
    $firstAdmin = User::factory()->create(['email_verified_at' => now()]);
    $firstAdmin->assignRole('Admin');
    $secondAdmin = User::factory()->create(['email_verified_at' => now()]);
    $secondAdmin->assignRole('Admin');

    $widgetOrder = [
        'recent_entries',
        'entries_total',
        'media_total',
        'entries_published',
        'entries_attention',
        'quick_actions',
    ];
    $visibleWidgets = ['recent_entries', 'entries_total', 'media_total'];

    $this->actingAs($firstAdmin)
        ->put('/dashboard/preferences', [
            'widget_order' => $widgetOrder,
            'visible_widgets' => $visibleWidgets,
        ])
        ->assertRedirect();

    $this->actingAs($firstAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('widgetOrder', $widgetOrder)
            ->where('visibleWidgets', $visibleWidgets)
            ->where('availableWidgets', [
                'entries_total',
                'entries_published',
                'entries_attention',
                'media_total',
                'recent_entries',
                'quick_actions',
            ]));

    $this->actingAs($secondAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('widgetOrder', [
                'entries_total',
                'entries_published',
                'entries_attention',
                'media_total',
                'recent_entries',
                'quick_actions',
            ])
            ->where('visibleWidgets', [
                'entries_total',
                'entries_published',
                'entries_attention',
                'media_total',
                'recent_entries',
                'quick_actions',
            ]));
});

test('dashboard hides previously saved widgets when permission is revoked', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $allWidgets = [
        'entries_total',
        'entries_published',
        'entries_attention',
        'media_total',
        'recent_entries',
        'quick_actions',
    ];

    $this->actingAs($admin)
        ->put('/dashboard/preferences', [
            'widget_order' => $allWidgets,
            'visible_widgets' => $allWidgets,
        ])
        ->assertRedirect();

    Role::findByName('Admin')->revokePermissionTo('entries.view');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('metrics.entriesTotal', null)
            ->where('metrics.published', null)
            ->where('metrics.needsAttention', null)
            ->where('recentEntries', [])
            ->where('availableWidgets', ['media_total', 'quick_actions'])
            ->where('widgetOrder', ['media_total', 'quick_actions'])
            ->where('visibleWidgets', ['media_total', 'quick_actions']));
});

test('dashboard rejects unknown or duplicate widget IDs without overwriting preferences', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $savedOrder = [
        'entries_total',
        'entries_published',
        'entries_attention',
        'media_total',
        'recent_entries',
        'quick_actions',
    ];
    $savedVisible = ['entries_total', 'recent_entries'];

    $this->actingAs($admin)
        ->put('/dashboard/preferences', [
            'widget_order' => $savedOrder,
            'visible_widgets' => $savedVisible,
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->put('/dashboard/preferences', [
            'widget_order' => ['unknown_widget'],
            'visible_widgets' => [],
        ])
        ->assertSessionHasErrors('widget_order.0');

    $this->actingAs($admin)
        ->put('/dashboard/preferences', [
            'widget_order' => ['entries_total', 'entries_total'],
            'visible_widgets' => [],
        ])
        ->assertSessionHasErrors('widget_order.1');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('widgetOrder', $savedOrder)
            ->where('visibleWidgets', $savedVisible));
});
