<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EntryStatus;
use App\Models\ContentType;
use App\Models\Entry;
use App\Models\Setting;
use App\Models\User;
use App\Modules\Themes\SakinaIdamanContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SakinaIdamanSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->firstOrFail();

        foreach (SakinaIdamanContent::organization() as $key => $value) {
            $settingKey = match ($key) {
                'name' => 'site_name',
                'tagline' => 'tagline',
                'emergency_phone' => 'emergency_phone',
                'phone' => 'phone',
                'phone_secondary' => 'phone_secondary',
                'whatsapp' => 'whatsapp',
                'whatsapp_display' => 'whatsapp_display',
                'email' => 'contact_email',
                'address' => 'address',
                'hours' => 'service_hours',
                'accreditation' => 'accreditation',
                'timezone' => 'timezone',
                default => null,
            };

            if ($settingKey !== null) {
                Setting::setValue($settingKey, $value);
            }
        }

        $serviceType = ContentType::query()->where('handle', 'service')->firstOrFail();
        foreach (SakinaIdamanContent::services() as $service) {
            $this->saveEntry($serviceType, $service['slug'], [
                'author_id' => $author->id,
                'title' => $service['title'],
                'excerpt' => $service['excerpt'],
                'content' => $service['content'],
                'fields' => [
                    'category' => $service['category'],
                    'schedule_summary' => $service['schedule_summary'],
                    'location' => $service['location'],
                    'image' => $service['image'],
                    'gallery' => $service['gallery'],
                    'highlights' => $service['highlights'],
                ],
            ]);
        }

        $doctorType = ContentType::query()->where('handle', 'doctor')->firstOrFail();
        foreach (SakinaIdamanContent::doctors() as $doctor) {
            $this->saveEntry($doctorType, $doctor['slug'], [
                'author_id' => $author->id,
                'title' => $doctor['name'],
                'excerpt' => $doctor['excerpt'],
                'fields' => [
                    'specialty' => $doctor['specialty'],
                    'image' => $doctor['image'],
                ],
            ]);
        }

        $postType = ContentType::query()->where('handle', 'post')->firstOrFail();
        foreach (SakinaIdamanContent::posts() as $post) {
            $this->saveEntry($postType, $post['slug'], [
                'author_id' => $author->id,
                'title' => $post['title'],
                'excerpt' => $post['excerpt'],
                'content' => $post['content'],
                'fields' => ['image' => $post['image']],
                'published_at' => Carbon::parse($post['published_at'], 'Asia/Jakarta'),
                'meta_title' => $post['title'],
                'meta_description' => $post['excerpt'],
            ]);
        }

        $pageType = ContentType::query()->where('handle', 'page')->firstOrFail();
        foreach (SakinaIdamanContent::pages() as $page) {
            $this->saveEntry($pageType, $page['slug'], [
                'author_id' => $author->id,
                'title' => $page['title'],
                'excerpt' => $page['excerpt'],
                'content' => ['type' => 'doc', 'content' => []],
                'meta_title' => $page['meta_title'],
                'meta_description' => $page['meta_description'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function saveEntry(ContentType $contentType, string $slug, array $attributes): Entry
    {
        $entry = Entry::query()->firstOrNew([
            'content_type_id' => $contentType->id,
            'slug' => $slug,
        ]);
        $entry->fill($attributes);
        $entry->status = EntryStatus::Published;
        $entry->published_at ??= now();
        $entry->save();

        return $entry;
    }
}
