<?php

use App\Models\Setting;
use App\Support\Delivery;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'delivery_zone')) {
                $table->string('delivery_zone', 80)->nullable()->after('shipping_method');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('phone');
                $table->string('city', 100)->nullable()->after('address');
                $table->string('state', 100)->nullable()->after('city');
            }
        });

        // Turn the current Lagos / outside-Lagos fees into the first two delivery zones.
        if (!Setting::where('key', 'delivery_zones')->exists()) {
            $zones = array_map([Delivery::class, 'normalize'], Delivery::defaultZones());
            Setting::set('delivery_zones', $zones, 'checkout', 'json');
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'delivery_zone')) {
                $table->dropColumn('delivery_zone');
            }
        });
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'address')) {
                $table->dropColumn(['address', 'city', 'state']);
            }
        });
        Setting::where('key', 'delivery_zones')->delete();
    }
};
