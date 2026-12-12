<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Timebox;
use Symfony\Component\HttpFoundation\Response;

class AuthenticationController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $administrator = (new Timebox)->call(function () use ($credentials) {
            $account = Administrator::query()->where('ten_dang_nhap', $credentials['username'])->first();

            if ($account?->canManageCatalog() && password_verify($credentials['password'], $account->mat_khau_bam)) {
                return $account;
            }

            return null;
        }, 250_000);

        if ($administrator === null) {
            return response()->json(['message' => 'Tên đăng nhập hoặc mật khẩu không hợp lệ.'], 401);
        }

        $expiresAt = now()->addHours(8);
        $token = $administrator->createToken('admin', ['admin'], $expiresAt);

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $token->plainTextToken,
            'expires_at' => $expiresAt->toISOString(),
            'admin' => $this->profile($administrator),
        ])->header('Cache-Control', 'no-store');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->profile($request->user('sanctum')));
    }

    public function logout(Request $request): Response
    {
        $request->user('sanctum')->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function profile(Administrator $administrator): array
    {
        return $administrator->only(['id', 'ten_dang_nhap', 'ho_ten', 'vai_tro']);
    }
}
