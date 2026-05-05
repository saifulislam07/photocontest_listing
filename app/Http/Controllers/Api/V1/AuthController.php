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

        return $this->success([
            'token_type' => 'Bearer',
            'access_token' => $user->createToken($request->input('device_name', 'mobile-app'))->plainTextToken,
            'user' => new UserResource($user->load('roles')),
        ], 'Registered successfully', status: 201);
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        return $this->success([
            'token_type' => 'Bearer',
            'access_token' => $user->createToken($request->input('device_name', 'mobile-app'))->plainTextToken,
            'user' => new UserResource($user->load('roles')),
        ], 'Logged in successfully');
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
