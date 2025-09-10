<?php

// packages/emmanuelsaleem/laravel-stripe-manager/src/Controllers/CustomerController.php

namespace EmmanuelSaleem\LaravelStripeManager\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\PaymentMethod;

class CustomerController extends Controller
{
    public function __construct()
    {
        Stripe::setApiKey(config('cashier.secret'));
    }

    public function index()
    {
        $customers = User::whereNotNull('stripe_id')->with('subscriptions')->paginate(15);
        return view('stripe-manager::customers.index', compact('customers'));
    }

    public function show(User $customer)
    {
        $customer->load('subscriptions.product', 'subscriptions.pricing');
        
        $paymentMethods = [];
        if ($customer->hasStripeId()) {
            try {
                $paymentMethods = $customer->paymentMethods();
            } catch (\Exception $e) {
                // Handle error silently
            }
        }

        return view('stripe-manager::customers.show', compact('customer', 'paymentMethods'));
    }

    public function create()
    {
        $users = User::whereNull('stripe_id')->get();
        return view('stripe-manager::customers.create', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email',
        ]);

        try {
            $user = User::findOrFail($request->user_id);
            
            // Create Stripe customer
            $user->createAsStripeCustomer([
                'name' => $request->name,
                'email' => $request->email,
            ]);

            return redirect()->route('stripe-manager.customers.index')
                ->with('success', 'Customer created successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Error creating customer: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function setupPaymentMethod(User $customer)
    {
        if (!$customer->hasStripeId()) {
            return back()->with('error', 'Customer must have Stripe ID first.');
        }

        $intent = $customer->createSetupIntent();
        
        return view('stripe-manager::customers.setup-payment', compact('customer', 'intent'));
    }
}