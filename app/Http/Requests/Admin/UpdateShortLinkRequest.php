<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shortLink = $this->route('shortLink');

        return $shortLink ? ($this->user()?->can('update', $shortLink) ?? false) : false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $shortLinkId = $this->route('shortLink')?->id;

        return [
            'title' => ['nullable', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/', 'not_regex:/^\d+$/', Rule::unique('short_links', 'code')->ignore($shortLinkId)],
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
