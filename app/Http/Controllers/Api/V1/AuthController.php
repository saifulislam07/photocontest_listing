<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangePasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Requests\Api\V1\ResetPasswordRequest;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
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

    /**
     * Complete a reset started by forgotPassword().
     *
     * Every existing token is revoked on success. Someone resetting their
     * password is often doing it because the account is compromised, so
     * leaving other sessions alive would defeat the point.
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PasswordReset) {
            // Expired or already-used tokens land here; the message comes from
            // Laravel's own translations.
            return $this->error(__($status), ErrorCode::ValidationError, ['email' => [__($status)]]);
        }

        return $this->success(null, 'Password has been reset. You can now log in.');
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
