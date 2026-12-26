<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Inviting friends: the inviter earns store credit from a friend's first paid order.
 *
 * The reward is a share of the money the friend really paid, so inviting yourself with a
 * second account can never bring in more than it costs.
 */
class ReferralService
{
    public const REWARD_PERCENT = 5;

    public function findInviter(?string $code): ?User
    {
        return $code ? User::query()->where('referral_code', strtoupper($code))->first() : null;
    }

    /** What the inviter earns when this order is paid. Call before marking it as paid. */
    public function rewardFor(Order $order): int
    {
        $buyer = $order->user;
        $earns = $buyer->referred_by !== null
            && $buyer->orders()->where('status', OrderStatus::Paid)->doesntExist();

        return $earns ? intdiv($order->dueCents() * self::REWARD_PERCENT, 100) : 0;
    }

    public function earnedCents(User $user): int
    {
        return (int) Order::query()
            ->whereIn('user_id', User::query()->where('referred_by', $user->id)->select('id'))
            ->sum('referral_reward_cents');
    }

    /**
     * Credit left to spend. It is counted from the orders instead of being stored, so it
     * cannot disagree with them, and an unpaid order gives its credit back by expiring.
     */
    public function balanceCents(User $user): int
    {
        $spent = (int) $user->orders()
            ->where(fn (Builder $query) => $query
                ->where('status', OrderStatus::Paid)
                ->orWhere(fn (Builder $query) => $query->awaitingPayment()))
            ->sum('credit_cents');

        return max(0, $this->earnedCents($user) - $spent);
    }
}
