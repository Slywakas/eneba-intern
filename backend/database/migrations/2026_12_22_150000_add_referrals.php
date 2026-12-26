<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 12)->nullable()->unique();
            // No foreign key on purpose: SQLite would rebuild the whole table to add one, and
            // user rows are never deleted anyway (see AccountController::destroy).
            $table->unsignedBigInteger('referred_by')->nullable()->index();
        });

        Schema::table('orders', function (Blueprint $table) {
            // The part of the total that is paid with store credit.
            $table->unsignedInteger('credit_cents')->default(0);
            // What the person who invited this buyer earned from the order.
            $table->unsignedInteger('referral_reward_cents')->default(0);
        });

        foreach (DB::table('users')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['referral_code' => User::newReferralCode()]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['credit_cents', 'referral_reward_cents']));
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['referral_code']);
            $table->dropIndex(['referred_by']);
            $table->dropColumn(['referral_code', 'referred_by']);
        });
    }
};
