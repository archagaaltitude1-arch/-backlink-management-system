<?php

namespace App\Support;

class PublisherFacts
{
    /**
     * Languages an admin can store on a publisher website.
     *
     * @return list<string>
     */
    public static function languages(): array
    {
        $languages = array_values(array_unique([
            ...GlobalSettingDefaults::languages(),
            'Portuguese',
            'Dutch',
            'Italian',
        ]));
        sort($languages);

        return $languages;
    }

    /**
     * Fill language, Google News, and foreign-language anchors when a site
     * does not store them yet. The same domain always produces the same values.
     *
     * @return array{language: string, google_news: bool, foreign_language_accepted: bool}
     */
    public static function complete(?string $language, ?bool $googleNews, ?bool $foreignLanguage, string $domain): array
    {
        $seed = abs(crc32($domain));
        $languages = ['English', 'Spanish', 'German', 'French', 'Portuguese', 'Dutch', 'Italian'];
        $resolved = $language !== null && $language !== '' && $language !== '—'
            ? $language
            : $languages[$seed % count($languages)];

        return [
            'language' => $resolved,
            'google_news' => $googleNews ?? ((($seed >> 3) & 1) === 1),
            'foreign_language_accepted' => $foreignLanguage ?? ($resolved !== 'English'),
        ];
    }
}
