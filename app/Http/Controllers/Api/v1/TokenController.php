<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController extends Controller
{
    /**
     * POST /api/v1/tokens: swap an email and password for a new API token.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            // The IP address only: never the email typed (it may be someone else's) or the password.
            Log::notice('Failed login attempt.', ['ip' => $request->ip()]);

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $token = $user->createToken($validated['device_name']);

        return response()->json(['token' => $token->plainTextToken], 201);
    }

    /**
     * DELETE /api/v1/tokens/current: revoke the token this request was sent with.
     */
    public function destroy(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        // No real token (in tests, actingAs()): only Sanctum's stand-in TransientToken. Nothing to delete.
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}
