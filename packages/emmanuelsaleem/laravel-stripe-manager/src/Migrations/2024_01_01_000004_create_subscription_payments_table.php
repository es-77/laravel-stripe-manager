<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stripe_subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('stripe_subscriptions')->onDelete('cascade');
            $table->string('stripe_payment_intent_id')->unique();
            $table->integer('amount'); // in cents
            $table->string('currency', 3)->default('usd');
            $table->string('status');
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('stripe_subscription_payments');
    }
};