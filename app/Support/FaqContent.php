<?php

namespace App\Support;

/**
 * Single source for the public FAQ: the home page section, the /faq page,
 * the server-rendered HTML for crawlers and the FAQPage JSON-LD all read from here,
 * so the visible answers and the structured data can never drift apart.
 */
class FaqContent
{
    public const TITLE = 'LinksBee FAQ: Backlinks, Guest Posts & Link Building';

    public const DESCRIPTION = 'Answers about LinksBee, how backlinks support SEO, the difference between guest posts and contextual links, and how to order backlink placements.';

    /**
     * @return list<array{id: string, question: string, answer: string, links: list<array{label: string, href: string}>}>
     */
    public static function items(): array
    {
        return [
            [
                'id' => 'what-is-linksbee',
                'question' => 'What is LinksBee and how does it help improve SEO?',
                'answer' => 'LinksBee is an online backlink marketplace that helps businesses and SEO professionals discover and purchase backlink placements to support website authority, organic visibility and link-building strategies.',
                'links' => [],
            ],
            [
                'id' => 'what-are-backlinks',
                'question' => 'What are backlinks, and why are they important for SEO?',
                'answer' => 'Backlinks are links from one website to another. They help search engines discover content and understand relationships between websites. Relevant, high-quality backlinks can support SEO performance.',
                'links' => [],
            ],
            [
                'id' => 'backlink-services',
                'question' => 'What backlink services does LinksBee offer?',
                'answer' => 'LinksBee offers three main backlink services: Guest Posts, Contextual Links and Text Links. Customers can explore available opportunities and choose placements according to their SEO requirements.',
                'links' => [
                    ['label' => 'Guest Posts', 'href' => '/services/guest-post'],
                    ['label' => 'Contextual Links', 'href' => '/services/contextual-link'],
                    ['label' => 'Text Links', 'href' => '/services/text-link'],
                ],
            ],
            [
                'id' => 'guest-post-vs-contextual',
                'question' => 'What is the difference between guest posting and contextual link building?',
                'answer' => 'Guest posting involves publishing a new article on another website with a link to your website. Contextual link building involves placing a relevant link within an existing published article.',
                'links' => [
                    ['label' => 'Guest Posts', 'href' => '/services/guest-post'],
                    ['label' => 'Contextual Links', 'href' => '/services/contextual-link'],
                ],
            ],
            [
                'id' => 'how-to-purchase',
                'question' => 'How do I purchase backlinks through LinksBee?',
                'answer' => 'Create an account, browse available backlink opportunities, select your preferred service or package, proceed to checkout and complete your order. You can track your order through your customer dashboard.',
                'links' => [],
            ],
            [
                'id' => 'ranking-guarantee',
                'question' => 'Do backlinks guarantee higher Google rankings?',
                'answer' => 'No. Backlinks do not guarantee higher Google rankings. Search engines consider multiple factors, including content quality, relevance, website experience and backlink quality. Backlinks are one part of a broader SEO strategy.',
                'links' => [],
            ],
        ];
    }

    /**
     * FAQPage structured data built from the same text that is shown on the page.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ], self::items()),
        ];
    }
}
