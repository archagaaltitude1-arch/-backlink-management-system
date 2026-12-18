<?php

return [
    'demo' => env('MARKETPLACE_DEMO', false),
    'hide_urls' => env('MARKETPLACE_HIDE_URLS', false),
    'writing_addon_price' => null, // set by team; when null the writing add-on is not added to the subtotal
    'order_types' => [
        'content_placement' => [
            ['key' => 'write_and_publish', 'label' => 'Guest Post', 'help' => 'Our team writes and publishes the article on this website.', 'product_key' => 'guest_post', 'addon' => true],
            ['key' => 'contextual_link', 'label' => 'Contextual Link', 'help' => 'Your link placed inside relevant article text.', 'product_key' => 'contextual_link', 'addon' => false],
            ['key' => 'text_link', 'label' => 'Text Link', 'help' => 'A link on a relevant existing page.', 'product_key' => 'text_link', 'addon' => false],
        ],
        'link_insertion' => [
            ['key' => 'niche_edit', 'label' => 'Niche Edit', 'help' => 'Your link added to an existing article.', 'product_key' => 'niche_edit', 'addon' => false],
        ],
    ],
    'content_topics' => ['General', 'Business', 'Technology', 'Health', 'Finance', 'Travel', 'Lifestyle', 'Education', 'Home & Garden', 'Animals & Pets', 'Other'],
];
