<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\ShortLink;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ShortLink::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/', 'not_regex:/^\d+$/', Rule::unique('short_links', 'code')],
            'destination_url' => ['required', 'url:http,https', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode hanya boleh berisi huruf, angka, strip, dan garis bawah.',
            'code.not_regex' => 'Kode tidak boleh hanya angka agar tidak bentrok dengan ID.',
            'destination_url.url' => 'URL tujuan harus memakai http atau https.',
        ];
    }
}
