<?php

namespace EmmanuelSaleem\LaravelStripeManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StripeProductPricing extends Model
{
    protected $table = 'stripe_product_pricing';
    
    protected $fillable = [
        'product_id',
        'stripe_price_id',
        'amount',
        'currency',
        'interval',
        'interval_count',
        'active',
        'metadata'
    ];

    protected $casts = [
        'metadata' => 'array',
        'active' => 'boolean'
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(StripeProduct::class, 'product_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(StripeSubscription::class, 'pricing_id');
    }

    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount / 100, 2);
    }
}