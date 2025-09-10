<?php

namespace EmmanuelSaleem\LaravelStripeManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class StripeSubscription extends Model
{
    protected $table = 'stripe_subscriptions';
    
    protected $fillable = [
        'user_id',
        'product_id',
        'pricing_id',
        'stripe_subscription_id',
        'status',
        'trial_ends_at',
        'ends_at'
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'ends_at' => 'datetime'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StripeProduct::class, 'product_id');
    }

    public function pricing(): BelongsTo
    {
        return $this->belongsTo(StripeProductPricing::class, 'pricing_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StripeSubscriptionPayment::class, 'subscription_id');
    }
}