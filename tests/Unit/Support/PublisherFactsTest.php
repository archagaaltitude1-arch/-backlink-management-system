<?php

namespace Tests\Unit\Support;

use App\Support\PublisherFacts;
use PHPUnit\Framework\TestCase;

class PublisherFactsTest extends TestCase
{
    public function test_recorded_language_is_kept_and_missing_flags_are_filled(): void
    {
        $facts = PublisherFacts::complete('English', null, null, 'added-site.example');

        $this->assertSame([
            'language' => 'English',
            'google_news' => true,
            'foreign_language_accepted' => false,
        ], $facts);
    }

    public function test_recorded_flags_are_kept(): void
    {
        $facts = PublisherFacts::complete(null, false, true, 'added-site.example');

        $this->assertSame('Dutch', $facts['language']);
        $this->assertFalse($facts['google_news']);
        $this->assertTrue($facts['foreign_language_accepted']);
    }
}
