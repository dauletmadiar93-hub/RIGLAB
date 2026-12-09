<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id(); $t->string('slug')->unique(); $t->string('name'); $t->string('brand');
            $t->string('category', 20)->index(); $t->string('summary'); $t->text('description');
            $t->unsignedInteger('price'); $t->unsignedInteger('stock')->default(0);
            $t->string('image'); $t->json('specs'); $t->boolean('active')->default(true);
            $t->boolean('featured')->default(false); $t->timestamps();
        });
        Schema::create('cart_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('quantity'); $t->timestamps(); $t->unique(['user_id', 'product_id']);
        });
        Schema::create('builds', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80); $t->json('parts'); $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->uuid('checkout_token')->unique(); $t->string('customer_name', 100);
            $t->string('phone', 30); $t->string('city', 80); $t->string('address', 255);
            $t->unsignedBigInteger('total'); $t->string('status', 20)->default('new'); $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name'); $t->unsignedInteger('unit_price'); $t->unsignedTinyInteger('quantity'); $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['order_items', 'orders', 'builds', 'cart_items', 'products'] as $table) Schema::dropIfExists($table);
    }
};
