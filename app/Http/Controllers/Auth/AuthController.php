<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Cart\Services\CartService;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {
    }

    /** POST /register (FR-01) */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => Hash::make($request->validated('password')),
        ]);

        $user->assignRole('customer');

        $this->mergeGuestCartIfPresent($request, $user->id);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'phone']),
            'token' => $token,
        ], 201);
    }

    /** POST /login (FR-01) */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated. Please contact support.'],
            ]);
        }

        $this->mergeGuestCartIfPresent($request, $user->id);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'phone']),
            'token' => $token,
        ]);
    }

    /** POST /logout */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    /** GET /me — the authenticated user's own profile (FR-13) */
    public function me(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->only(['id', 'name', 'email', 'phone', 'created_at'])
        );
    }

    /**
     * If the client sent a guest session id, fold that guest cart into
     * the now-identified customer's cart (see CartService::mergeGuestCart).
     */
    private function mergeGuestCartIfPresent(Request $request, int $userId): void
    {
        $sessionId = $request->header('X-Guest-Session-Id');

        if ($sessionId) {
            $this->cartService->mergeGuestCart($sessionId, $userId);
        }
    }
}
