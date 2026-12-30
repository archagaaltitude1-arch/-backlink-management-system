<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class Website extends Model
{
    protected $fillable = [
        'website_name',
        'domain',
        'url',
        'niche',
        'language',
        'google_news',
        'foreign_language',
        'top_countries',
        'description',
        'domain_rating',
        'domain_authority',
        'trust_flow',
        'citation_flow',
        'page_authority',
        'monthly_traffic',
        'organic_keywords',
        'spam_score',
        'backlinks',
        'referring_domains',
        'price',
        'credit_cost',
        'status',
        'backlinks_refreshed_at',
        'metrics_refreshed_at',
    ];

    protected function casts(): array
    {
        return [
            'spam_score' => 'decimal:1',
            'price' => 'decimal:2',
            'credit_cost' => 'integer',
            'top_countries' => 'array',
            'backlinks_refreshed_at' => 'datetime',
            'metrics_refreshed_at' => 'datetime',
        ];
    }

    protected function googleNews(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?bool => $this->nullableBoolean($value),
        );
    }

    protected function foreignLanguage(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): ?bool => $this->nullableBoolean($value),
        );
    }

    private function nullableBoolean(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return is_bool($parsed) ? $parsed : null;
    }

    /**
     * @param  Builder<Website>  $query
     * @return Builder<Website>
     */
    public function scopeListedPublicly(Builder $query): Builder
    {
        if (config('marketplace.demo') || ! Schema::hasColumn($this->getTable(), 'domain')) {
            return $query;
        }

        return $query->where(function (Builder $websites): void {
            $websites->whereNull('domain')
                ->orWhere('domain', 'not like', '%.example');
        });
    }

    public function isListedPublicly(): bool
    {
        if (config('marketplace.demo')) {
            return true;
        }

        $domain = mb_strtolower(trim((string) $this->domain));

        return $domain === '' || ! str_ends_with($domain, '.example');
    }

    public function seoMetric(): HasOne
    {
        return $this->hasOne(SeoMetric::class);
    }

    public function niches(): BelongsToMany
    {
        return $this->belongsToMany(Niche::class, 'website_niches')
            ->using(WebsiteNiche::class)
            ->withTimestamps();
    }
}
