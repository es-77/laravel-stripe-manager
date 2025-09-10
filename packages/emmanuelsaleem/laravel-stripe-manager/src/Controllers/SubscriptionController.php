<?php


// packages/emmanuelsaleem/laravel-stripe-manager/src/Controllers/SubscriptionController.php

namespace EmmanuelSaleem\LaravelStripeManager\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use EmmanuelSaleem\LaravelStripeManager\Models\StripeProduct;
use EmmanuelSaleem\LaravelStripeManager\Models\StripeProductPricing;
use EmmanuelSaleem\LaravelStripeManager\Models\StripeSubscription;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SubscriptionController extends Controller
{
    public function index()
    {
        $subscriptions = StripeSubscription::with('user', 'product', 'pricing')
            ->orderBy('created_at', 'desc')
            ->paginate(15);
            
        return view('stripe-manager::subscriptions.index', compact('subscriptions'));
    }

    public function create()
    {
        $customers = User::whereNotNull('stripe_id')->get();
        $products = StripeProduct::where('active', true)->with('pricing')->get();
        
        return view('stripe-manager::subscriptions.create', compact('customers', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:users,id',
            'pricing_id' => 'required|exists:stripe_product_pricing,id',
            'trial_days' => 'nullable|integer|min:0|max:365',
        ]);

        try {
            $customer = User::findOrFail($request->customer_id);
            $pricing = StripeProductPricing::with('product')->findOrFail($request->pricing_id);

            if (!$customer->hasStripeId()) {
                return back()->with('error', 'Customer must have a Stripe ID first.');
            }

            $subscriptionBuilder = $customer->newSubscription('default', $pricing->stripe_price_id);

            if ($request->trial_days) {
                $subscriptionBuilder->trialDays($request->trial_days);
            }

            $subscription = $subscriptionBuilder->create();

            // Save locally
            StripeSubscription::create([
                'user_id' => $customer->id,
                'product_id' => $pricing->product_id,
                'pricing_id' => $pricing->id,
                'stripe_subscription_id' => $subscription->id,
                'status' => $subscription->status,
                'trial_ends_at' => $subscription->trial_end ? Carbon::createFromTimestamp($subscription->trial_end) : null,
                'ends_at' => null,
            ]);

            return redirect()->route('stripe-manager.subscriptions.index')
                ->with('success', 'Subscription created successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error creating subscription: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(StripeSubscription $subscription)
    {
        $subscription->load('user', 'product', 'pricing', 'payments');
        return view('stripe-manager::subscriptions.show', compact('subscription'));
    }

    public function cancel(StripeSubscription $subscription)
    {
        try {
            $customer = $subscription->user;
            $stripeSubscription = $customer->subscription('default');
            
            if ($stripeSubscription && $stripeSubscription->stripe_id === $subscription->stripe_subscription_id) {
                $stripeSubscription->cancel();
                
                $subscription->update([
                    'status' => 'canceled',
                    'ends_at' => now(),
                ]);
            }

            return back()->with('success', 'Subscription canceled successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error canceling subscription: ' . $e->getMessage());
        }
    }

    public function resume(StripeSubscription $subscription)
    {
        try {
            $customer = $subscription->user;
            $stripeSubscription = $customer->subscription('default');
            
            if ($stripeSubscription && $stripeSubscription->stripe_id === $subscription->stripe_subscription_id) {
                $stripeSubscription->resume();
                
                $subscription->update([
                    'status' => 'active',
                    'ends_at' => null,
                ]);
            }

            return back()->with('success', 'Subscription resumed successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error resuming subscription: ' . $e->getMessage());
        }
    }
}