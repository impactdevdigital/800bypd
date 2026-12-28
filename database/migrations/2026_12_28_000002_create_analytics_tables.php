<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * First-party, cookie-free visitor analytics.
 *
 * page_views:    one row per storefront page view. No IP address is stored:
 *                visitors are a salted hash that changes every day.
 * cart_sessions: the latest contents of each shopper's cart, so carts that
 *                never became an order (abandoned carts) can be reported.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->char('visitor_hash', 32);
            $table->char('session_hash', 32);
            $table->string('path', 255);
            $table->string('route_name', 100)->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('source', 150)->nullable();
            $table->string('device', 10)->default('desktop');
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index('session_hash');
            $table->index(['product_id', 'created_at']);
            $table->index(['route_name', 'created_at']);
        });

        Schema::create('cart_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('session_hash', 32);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('items');
            $table->unsignedInteger('item_count')->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->char('fingerprint', 32);
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('last_activity_at')->useCurrent();
            $table->timestamps();

            $table->index(['session_hash', 'order_id']);
            $table->index('last_activity_at');
            $table->index('created_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_test')->default(false)->after('payment_status');
            $table->index(['is_test', 'payment_status']);
        });

        // Paystack has only ever run on test keys so far: every existing card order is a test.
        if (str_starts_with((string) config('services.paystack.secret_key'), 'sk_test_')) {
            DB::table('orders')->where('payment_method', 'paystack')->update(['is_test' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['is_test', 'payment_status']);
            $table->dropColumn('is_test');
        });
        Schema::dropIfExists('cart_sessions');
        Schema::dropIfExists('page_views');
    }
};
