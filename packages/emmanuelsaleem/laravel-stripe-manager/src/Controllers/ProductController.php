<?php
// packages/emmanuelsaleem/laravel-stripe-manager/src/Controllers/ProductController.php

namespace EmmanuelSaleem\LaravelStripeManager\Controllers;

use App\Http\Controllers\Controller;
use EmmanuelSaleem\LaravelStripeManager\Models\StripeProduct;
use EmmanuelSaleem\LaravelStripeManager\Models\StripeProductPricing;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Product;
use Stripe\Price;

class ProductController extends Controller
{
    public function __construct()
    {
        Stripe::setApiKey(config('cashier.secret'));
    }

    public function index()
    {
        $products = StripeProduct::with('pricing')->paginate(10);
        return view('stripe-manager::products.index', compact('products'));
    }

    public function create()
    {
        return view('stripe-manager::products.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'prices' => 'required|array|min:1',
            'prices.*.amount' => 'required|numeric|min:0',
            'prices.*.currency' => 'required|string|size:3',
            'prices.*.interval' => 'nullable|in:day,week,month,year',
            'prices.*.interval_count' => 'nullable|integer|min:1',
        ]);

        try {
            // Create product in Stripe
            $stripeProduct = Product::create([
                'name' => $request->name,
                'description' => $request->description,
            ]);

            // Save product locally
            $product = StripeProduct::create([
                'stripe_id' => $stripeProduct->id,
                'name' => $request->name,
                'description' => $request->description,
                'active' => true,
            ]);

            // Create prices
            foreach ($request->prices as $priceData) {
                $stripePriceData = [
                    'unit_amount' => $priceData['amount'] * 100, // Convert to cents
                    'currency' => $priceData['currency'],
                    'product' => $stripeProduct->id,
                ];

                if (!empty($priceData['interval'])) {
                    $stripePriceData['recurring'] = [
                        'interval' => $priceData['interval'],
                        'interval_count' => $priceData['interval_count'] ?? 1,
                    ];
                }

                $stripePrice = Price::create($stripePriceData);

                StripeProductPricing::create([
                    'product_id' => $product->id,
                    'stripe_price_id' => $stripePrice->id,
                    'amount' => $priceData['amount'] * 100,
                    'currency' => $priceData['currency'],
                    'interval' => $priceData['interval'],
                    'interval_count' => $priceData['interval_count'] ?? 1,
                    'active' => true,
                ]);
            }

            return redirect()->route('stripe-manager.products.index')
                ->with('success', 'Product created successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error creating product: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(StripeProduct $product)
    {
        $product->load('pricing', 'subscriptions.user');
        return view('stripe-manager::products.show', compact('product'));
    }

    public function edit(StripeProduct $product)
    {
        $product->load('pricing');
        return view('stripe-manager::products.edit', compact('product'));
    }

    public function update(Request $request, StripeProduct $product)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'active' => 'boolean',
        ]);

        try {
            // Update product in Stripe
            Product::update($product->stripe_id, [
                'name' => $request->name,
                'description' => $request->description,
                'active' => $request->boolean('active'),
            ]);

            // Update product locally
            $product->update([
                'name' => $request->name,
                'description' => $request->description,
                'active' => $request->boolean('active'),
            ]);

            return redirect()->route('stripe-manager.products.index')
                ->with('success', 'Product updated successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error updating product: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(StripeProduct $product)
    {
        try {
            // Archive product in Stripe (can't delete products with prices)
            Product::update($product->stripe_id, ['active' => false]);
            
            // Update locally
            $product->update(['active' => false]);

            return redirect()->route('stripe-manager.products.index')
                ->with('success', 'Product archived successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error archiving product: ' . $e->getMessage());
        }
    }
}
