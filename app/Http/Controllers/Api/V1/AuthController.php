<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangePasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest $request)
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));
        Role::firstOrCreate(['name' => 'Free User']);
        $user->assignRole('Free User');

        return $this->success(
            $this->issueToken($user, $request) + ['user' => new UserResource($user->load('roles'))],
            'Registered successfully',
            status: 201,
        );
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        return $this->success(
            $this->issueToken($user, $request) + ['user' => new UserResource($user->load('roles'))],
            'Logged in successfully',
        );
    }

    /**
     * Plan §4.2 — tokens minted here carry the 'user' ability only, so a token
     * from the public app can never be replayed against /api/admin, and they
     * expire (config/sanctum.php) instead of living forever.
     *
     * @return array<string, mixed>
     */
    private function issueToken(User $user, Request $request): array
    {
        $expiresAt = config('sanctum.expiration')
            ? now()->addMinutes((int) config('sanctum.expiration'))
            : null;

        $token = $user->createToken(
            $request->input('device_name', 'mobile-app'),
            ['user'],
            $expiresAt,
        );

        return [
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => $expiresAt?->toIso8601String(),
        ];
    }

    public function me(Request $request)
    {
        return $this->success(new UserResource($request->user()->load('roles')));
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $request->user()->update($request->validated());

        return $this->success(new UserResource($request->user()->fresh()->load('roles')), 'Profile updated');
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $request->user()->update(['password' => $request->password]);

        return $this->success(null, 'Password changed');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        return $this->success(null, 'Password reset link sent when the email exists.');
    }

    public function resendVerification(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return $this->success(null, 'Verification email sent');
    }

    public function deleteAccount(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $request->user()->tokens()->delete();
        $request->user()->delete();

        return $this->success(null, 'Account deleted');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->success(null, 'Logged out');
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return $this->success(null, 'Logged out from all devices');
    }
}
