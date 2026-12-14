<?php

namespace App\Http\Requests\Admin;

use App\Models\Website;
use App\Support\BrowseCountries;
use App\Support\PublisherFacts;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $countries = [];

        foreach ($this->input('countries', []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $code = strtoupper(trim((string) ($row['code'] ?? '')));
            $percent = trim((string) ($row['percent'] ?? ''));

            if ($code === '' && $percent === '') {
                continue;
            }

            $countries[] = [
                'code' => $code,
                'percent' => $percent,
            ];
        }

        $this->merge(['countries' => $countries]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $website = $this->route('website');
        $websiteId = $website instanceof Website ? $website->id : null;

        return [
            'website_name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', Rule::unique('websites', 'domain')->ignore($websiteId)],
            'url' => ['required', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'credit_cost' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive', 'pending'])],
            'niche_ids' => ['nullable', 'array'],
            'niche_ids.*' => ['integer', 'exists:niches,id'],
            'DR' => ['required', 'numeric', 'min:0', 'max:100'],
            'DA' => ['required', 'numeric', 'min:0', 'max:100'],
            'TF' => ['required', 'numeric', 'min:0', 'max:100'],
            'CF' => ['required', 'numeric', 'min:0', 'max:100'],
            'traffic' => ['required', 'integer', 'min:0'],
            'spam_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'backlinks' => ['required', 'integer', 'min:0'],
            'language' => ['required', 'string', Rule::in(PublisherFacts::languages())],
            'google_news' => ['required', 'boolean'],
            'foreign_language' => ['required', 'boolean'],
            'countries' => ['required', 'array', 'min:1', 'max:5', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_array($value)) {
                    return;
                }

                $codes = array_column($value, 'code');

                if (count($codes) !== count(array_unique($codes))) {
                    $fail('Each country can only be added once.');
                }

                $sum = array_sum(array_map(fn (mixed $row): float => is_array($row) ? (float) ($row['percent'] ?? 0) : 0, $value));

                if ($sum > 100) {
                    $fail('Country shares cannot add up to more than 100%.');
                }
            }],
            'countries.*.code' => ['required', 'string', Rule::in(array_column(BrowseCountries::all(), 'code'))],
            'countries.*.percent' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ];
    }
}
