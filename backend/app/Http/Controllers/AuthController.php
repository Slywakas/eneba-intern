<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** The signed-in user, or null for a guest: not being signed in is not an error here. */
    public function user(Request $request): JsonResponse
    {
        return $this->respond($request->user());
    }

    public function register(Request $request): JsonResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            // bcrypt ignores everything after 72 bytes, so longer passwords are refused.
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        $user = User::create($data); // the model hashes the password
        Auth::login($user);
        $request->session()->regenerate();

        return $this->respond($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $this->normalizeEmail($request);
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            // The same message for both cases, so it does not reveal who has an account.
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        // A new session id: one planted before the sign-in becomes useless.
        $request->session()->regenerate();

        return $this->respond($request->user());
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }

    private function respond(?User $user, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $user?->only('name', 'email')], $status);
    }
}
