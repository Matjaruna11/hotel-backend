<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بالدخول.',
            ], 403);
        }

        if (!in_array($user->role, ['admin', 'employee'])) {
            return response()->json([
                'success' => false,
                'message' => 'ليس لديك صلاحية الوصول.',
            ], 403);
        }

        return $next($request);
    }
}