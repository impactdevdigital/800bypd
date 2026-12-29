<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tracks the "complete your payment" reminders sent for unpaid online orders. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('payment_reminders_sent')->default(0)->after('payment_reference');
            $table->timestamp('last_payment_reminder_at')->nullable()->after('payment_reminders_sent');
        });

        // Orders placed before this feature never get reminders.
        DB::table('orders')->update(['payment_reminders_sent' => 2]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_reminders_sent', 'last_payment_reminder_at']);
        });
    }
};
