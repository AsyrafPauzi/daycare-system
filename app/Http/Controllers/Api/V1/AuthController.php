<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SaasPlan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ]);

        $user = User::query()->with(['organization.saasPlan'])->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $deviceName = $validated['device_name'] ?? $request->userAgent() ?? 'token';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request): JsonResponse
    {
        $request->user()->loadMissing(['organization.saasPlan']);

        return response()->json($this->userPayload($request->user()));
    }

    /**
     * Register a new school (organization) and its first center admin — dev / onboarding helper.
     */
    public function registerSchool(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ]);

        $slug = str()->slug($validated['organization_name']).'-'.str()->random(4);

        $planId = SaasPlan::query()->where('is_active', true)->orderBy('id')->value('id');

        $organization = Organization::query()->create([
            'name' => $validated['organization_name'],
            'slug' => $slug,
            'subscription_status' => SubscriptionStatus::Trial,
            'saas_plan_id' => $planId,
        ]);

        $user = User::query()->create([
            'organization_id' => $organization->id,
            'name' => $validated['admin_name'],
            'email' => $validated['admin_email'],
            'password' => $validated['password'],
            'role' => UserRole::CenterAdmin,
        ]);

        $deviceName = $validated['device_name'] ?? $request->userAgent() ?? 'token';
        $token = $user->createToken($deviceName)->plainTextToken;

        $user->load(['organization.saasPlan']);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'subscription_status' => $organization->subscription_status->value,
            ],
        ], 201);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->value,
            'organization_id' => $user->organization_id,
            'organization' => $user->organization ? [
                'id' => $user->organization->id,
                'name' => $user->organization->name,
                'slug' => $user->organization->slug,
                'subscription_status' => $user->organization->subscription_status->value,
                'saas_plan' => $user->organization->saasPlan ? [
                    'name' => $user->organization->saasPlan->name,
                    'slug' => $user->organization->saasPlan->slug,
                ] : null,
            ] : null,
        ];
    }
}
