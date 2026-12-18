<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethod extends Model
{
    protected $fillable = ['customer_id', 'label', 'brand', 'last_four', 'exp_month', 'exp_year', 'token_reference', 'is_default'];

    protected function casts(): array
    {
        return [
            'exp_month' => 'integer',
            'exp_year' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    public function isStripeCard(): bool
    {
        return str_starts_with($this->token_reference, 'pm_');
    }

    public function expiryLabel(): ?string
    {
        if ($this->exp_month === null || $this->exp_year === null) {
            return null;
        }

        return str_pad((string) $this->exp_month, 2, '0', STR_PAD_LEFT).'/'.substr((string) $this->exp_year, -2);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
