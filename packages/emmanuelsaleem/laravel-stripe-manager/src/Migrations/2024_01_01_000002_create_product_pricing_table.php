<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stripe_product_pricing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('stripe_products')->onDelete('cascade');
            $table->string('stripe_price_id')->unique();
            $table->integer('amount'); // in cents
            $table->string('currency', 3)->default('usd');
            $table->enum('interval', ['day', 'week', 'month', 'year'])->nullable();
            $table->integer('interval_count')->default(1);
            $table->boolean('active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('stripe_product_pricing');
    }
};