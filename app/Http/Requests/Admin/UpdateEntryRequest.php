<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\EntryStatus;
use App\Models\Entry;
use App\Rules\ValidEntryContent;
use App\Support\SeoMeta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entry = $this->route('entry');

        return $entry instanceof Entry
            ? ($this->user()?->can('update', $entry) ?? false)
            : false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $entry = $this->route('entry');
        $entryId = $entry instanceof Entry ? $entry->id : null;

        return [
            'content_type_id' => ['required', 'integer', 'exists:content_types,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('entries', 'slug')
                    ->ignore($entryId)
                    ->where('content_type_id', $this->integer('content_type_id')),
            ],
            'excerpt' => ['nullable', 'string'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'content' => ['nullable', new ValidEntryContent],
            'content_text' => ['nullable', 'string'],
            'status' => ['required', new Enum(EntryStatus::class)],
            'published_at' => ['nullable', 'date'],
            'scheduled_at' => ['nullable', 'date'],
            'term_ids' => ['nullable', 'array'],
            'term_ids.*' => ['integer', Rule::exists('terms', 'id')],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'string', 'max:255'],
            'og_image' => ['nullable', 'string', 'max:255'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:1000'],
            'twitter_title' => ['nullable', 'string', 'max:255'],
            'twitter_description' => ['nullable', 'string', 'max:1000'],
            'twitter_image' => ['nullable', 'string', 'max:255'],
            'schema_type' => ['nullable', 'string', Rule::in(SeoMeta::SCHEMA_TYPES)],
            'breadcrumb_title' => ['nullable', 'string', 'max:255'],
            'cornerstone' => ['nullable', 'boolean'],
            'robots_nofollow' => ['nullable', 'boolean'],
            'robots_advanced' => ['nullable', 'array'],
            'robots_advanced.*' => ['boolean'],
            'noindex' => ['nullable', 'boolean'],
        ];
    }
}
