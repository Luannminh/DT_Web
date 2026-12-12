<?php

namespace App\Http\Middleware;

use App\Models\Administrator;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RequireAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $administrator = $request->user('sanctum');

        if ($administrator === null) {
            return response()->json(['message' => 'Vui lòng đăng nhập.'], 401);
        }

        if (! $administrator instanceof Administrator
            || ! $administrator->canManageCatalog()
            || ! $administrator->currentAccessToken() instanceof PersonalAccessToken
            || ! $administrator->tokenCan('admin')
        ) {
            return response()->json(['message' => 'Bạn không có quyền quản trị.'], 403);
        }

        return $next($request);
    }
}
