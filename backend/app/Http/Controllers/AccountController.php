<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ReferralService;
use App\Services\SessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The signed-in user's own account. Sensitive changes ask for the password again. */
class AccountController extends Controller
{
    public function show(Request $request, ReferralService $referrals): JsonResponse
    {
        $user = $request->user();
        $paid = $user->orders()->where('status', OrderStatus::Paid);

        return response()->json(['data' => [
            'member_since' => $user->created_at->toIso8601String(),
            'paid_orders' => $paid->count(),
            'keys' => (int) OrderItem::query()->whereIn('order_id', $paid->select('id'))->sum('quantity'),
            'credit_cents' => $referrals->balanceCents($user),
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        User::normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            // The email is what one signs in with, so an unlocked computer is not enough.
            'current_password' => [
                Rule::requiredIf($request->input('email') !== $user->email), 'nullable', 'string', 'current_password',
            ],
        ]);
        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        return response()->json(['data' => $user->only('name', 'email')]);
    }

    public function updatePassword(Request $request, SessionService $sessions): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password'],
        ]);
        $request->user()->update(['password' => $data['password']]);

        // Whoever knew the old password must not stay signed in.
        $request->session()->regenerate(destroy: true);
        $sessions->end($request->user(), exceptId: $request->session()->getId());

        return response()->noContent();
    }

    public function sessions(Request $request, SessionService $sessions): JsonResponse
    {
        return response()->json(['data' => $sessions->list($request->user(), $request->session()->getId())]);
    }

    public function endOtherSessions(Request $request, SessionService $sessions): Response
    {
        $sessions->end($request->user(), exceptId: $request->session()->getId());

        return response()->noContent();
    }

    public function referrals(Request $request, ReferralService $referrals): JsonResponse
    {
        $user = $request->user();
        $friends = User::query()
            ->where('referred_by', $user->id)
            ->withSum('orders as reward_cents', 'referral_reward_cents')
            ->latest('id');

        return response()->json(['data' => [
            'code' => $user->referral_code,
            'reward_percent' => ReferralService::REWARD_PERCENT,
            'earned_cents' => $referrals->earnedCents($user),
            'credit_cents' => $referrals->balanceCents($user),
            'friends_count' => $friends->count(),
            'friends' => $friends->limit(50)->get()->map(fn (User $friend) => [
                // Only the first name: the inviter does not need to know more.
                'name' => Str::before($friend->name, ' '),
                'joined_at' => $friend->created_at->toIso8601String(),
                'reward_cents' => (int) $friend->reward_cents,
            ]),
        ]]);
    }

    /**
     * Removes the personal data but keeps the row, because orders are sales records and an
     * inviter's credit is counted from them.
     */
    public function destroy(Request $request, OrderService $orders, SessionService $sessions): Response
    {
        $request->validate(['password' => ['required', 'string', 'current_password']]);
        $user = $request->user();

        DB::transaction(function () use ($user, $orders, $sessions) {
            $orders->cancelUnpaid($user);
            $user->forceFill([
                'name' => 'Deleted user',
                'email' => "deleted-$user->id@deleted.invalid",
                'password' => Str::random(40),
                'referral_code' => null,
                'remember_token' => null,
            ])->save();
            $sessions->end($user);
        });

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
