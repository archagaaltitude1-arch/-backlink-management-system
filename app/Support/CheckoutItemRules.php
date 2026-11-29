<?php

namespace App\Support;

use App\Rules\MaxKeywords;
use Closure;

class CheckoutItemRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function forItems(): array
    {
        return [
            'items.*.target_url' => ['required', 'string', 'max:2048', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! TargetUrl::acceptable($value)) {
                    $fail('Enter a domain name, such as example.com/page.');
                }
            }],
            'items.*.url_format' => ['nullable', 'string', 'in:'.implode(',', TargetUrl::FORMATS)],
            'items.*.anchor_text' => ['required', 'string', 'min:15', 'max:20'],
            'items.*.article_topic' => ['required', 'string', 'max:255'],
            'items.*.keywords' => ['nullable', 'string', 'max:500', new MaxKeywords(5)],
            'items.*.requirements' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public static function normalizeItems(mixed $items): mixed
    {
        if (! is_array($items)) {
            return $items;
        }

        foreach ($items as $index => $item) {
            if (! is_array($item) || ! is_string($item['target_url'] ?? null)) {
                continue;
            }

            $format = is_string($item['url_format'] ?? null) ? $item['url_format'] : TargetUrl::HTTPS;
            $items[$index]['target_url'] = TargetUrl::format($item['target_url'], $format);
        }

        return $items;
    }
}
