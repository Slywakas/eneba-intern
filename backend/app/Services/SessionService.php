<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The places where a user is signed in. Each one is a row in the sessions table. */
class SessionService
{
    private const BROWSERS = ['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'];

    private const SYSTEMS = ['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux'];

    /** @return list<array{device: string, ip: ?string, last_active: string, current: bool}> */
    public function list(User $user, string $currentId): array
    {
        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '>', now()->subMinutes(config('session.lifetime'))->timestamp)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $session) => [
                'device' => $this->describe($session->user_agent ?? ''),
                'ip' => $session->ip_address,
                'last_active' => Carbon::createFromTimestamp($session->last_activity)->toIso8601String(),
                'current' => $session->id === $currentId,
            ])
            ->all();
    }

    /** Signs the user out everywhere, except in the given session. */
    public function end(User $user, ?string $exceptId = null): void
    {
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->delete();
    }

    /** For example "Chrome on Windows". The order matters: Edge also calls itself Chrome. */
    private function describe(string $userAgent): string
    {
        $find = function (array $names, string $default) use ($userAgent): string {
            foreach ($names as $needle => $name) {
                if (str_contains($userAgent, $needle)) {
                    return $name;
                }
            }

            return $default;
        };

        return $find(self::BROWSERS, 'Unknown browser').' on '.$find(self::SYSTEMS, 'unknown device');
    }
}
