<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateSampleBlogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'keywords' => ['required', 'string', 'min:3', 'max:500'],
            'language' => ['required', 'string', 'max:40'],
            'length' => ['required', Rule::in(['short', 'medium', 'long', 'extra'])],
            'writing_style' => ['required', Rule::in(['seo-ieee', 'seo-default', 'ieee-formal'])],
            'title_length' => ['required', Rule::in(['short', 'medium', 'long', 'extra'])],
            'title' => ['nullable', 'string', 'max:180'],
            'model' => ['nullable', Rule::in(['claude-sonnet-4-6', 'claude-sonnet-4-20250514', 'claude-haiku-4-5-20251001'])],
            'target_url' => ['nullable', 'string', 'max:255'],
            'anchor_text' => ['nullable', 'string', 'max:120'],
            'host_domain' => ['nullable', 'string', 'max:255'],
            'niche' => ['nullable', 'string', 'max:80'],
            'image_mode' => ['nullable', Rule::in(['free', 'ai'])],
            'watermark' => ['nullable', 'boolean'],
            'image_quality' => ['nullable', Rule::in(['low', 'medium', 'high'])],
            'author' => ['nullable', 'string', 'max:80'],
            'brand' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keywords.required' => 'Enter at least one primary keyword (separate additional LSI keywords with commas).',
            'keywords.min' => 'Enter a clear primary keyword or topic of at least 3 characters.',
        ];
    }
}
