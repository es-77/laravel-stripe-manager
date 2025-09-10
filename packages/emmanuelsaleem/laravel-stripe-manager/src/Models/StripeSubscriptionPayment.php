<?php

namespace EmmanuelSaleem\LaravelStripeManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StripeSubscriptionPayment extends Model
{
    protected $table = 'stripe_subscription_payments';
    
    protected $fillable = [
        'subscription_id',
        'stripe_payment_intent_id',
        'amount',
        'currency',
        'status',
        'paid_at',
        'metadata'
    ];

    protected $casts = [
        'metadata' => 'array',
        'paid_at' => 'datetime'
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(StripeSubscription::class, 'subscription_id');
    }

    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount / 100, 2);
    }
}