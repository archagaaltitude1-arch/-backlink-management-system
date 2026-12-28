<?php

namespace Tests\Feature\Customer;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['marketplace.demo' => true]);
    }

    public function test_site_lists_show_niche_specifications_above_the_chart(): void
    {
        $premium = $this->get(route('sites.show', 'premium-guest-posting-sites'));

        $premium->assertOk()
            ->assertSee('>Preview</h2>', false)
            ->assertSee('>Categories</h2>', false)
            ->assertSee('site-chart-bar', false)
            ->assertSee('Semrush<br>traffic', false)
            ->assertSee('Ahrefs<br>traffic', false)
            ->assertSee('nd-spark', false);

        $this->get(route('sites.show', 'link-insertions-niche-edits'))
            ->assertOk()
            ->assertDontSee('>Preview</h2>', false)
            ->assertSee('Search by niche', false)
            ->assertSee('Semrush traffic', false)
            ->assertSee('Foreign lang. allowed?', false);

        $this->get(route('sites.show', 'favorite-websites'))
            ->assertOk()
            ->assertSee('>Preview</h2>', false)
            ->assertSee('Open favorite websites');
    }
}
