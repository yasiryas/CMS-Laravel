<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\EntryStatus;
use App\Rules\ValidEntryContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('entries.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'content_type_id' => ['required', 'integer', 'exists:content_types,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('entries', 'slug')->where('content_type_id', $this->integer('content_type_id')),
            ],
            'excerpt' => ['nullable', 'string'],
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
            'noindex' => ['nullable', 'boolean'],
        ];
    }
}
