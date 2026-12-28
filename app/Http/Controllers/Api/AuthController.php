<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Same credentials, messages and lock-out as the web login; returns a token instead of a session. */
    public function login(LoginRequest $request): JsonResponse
    {
        $request->ensureIsNotRateLimited();

        if (! Auth::guard('web')->validate($request->only('email', 'password'))) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }
        RateLimiter::clear($request->throttleKey());

        return $this->withToken($request, User::where('email', $request->email)->firstOrFail());
    }

    public function register(Request $request, RegistrationService $registration): JsonResponse
    {
        $data = $request->validate(RegistrationService::rules());

        if ($data['role'] !== 'rider' && ! RegistrationService::typeMatchesRole($data['role'], $data['org_type'] ?? null)) {
            throw ValidationException::withMessages(['org_type' => 'Choose a type that matches your role.']);
        }

        $user = $registration->register($data);
        event(new Registered($user));

        return $this->withToken($request, $user->fresh(), 201);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        // Same answer either way, so the endpoint does not reveal who has an account.
        return response()->json(['message' => 'If that email has an account, a reset link is on its way.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', PasswordRule::defaults(), 'confirmed'],
        ]);
        // Changing the password signs out every phone (User model), so issue a new token here.
        $request->user()->update(['password' => $data['password']]);

        return $this->withToken($request, $request->user(), message: 'Password updated.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    private function withToken(Request $request, User $user, int $status = 200, ?string $message = null): JsonResponse
    {
        $name = mb_substr((string) $request->input('device_name', 'mobile'), 0, 60);

        return response()->json([
            'token' => $user->createToken($name)->plainTextToken,
            'user' => new UserResource($user),
            'message' => $message,
        ], $status);
    }
}
