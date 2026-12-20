<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح لك بالدخول أو الحساب موقوف.',
            ], 403);
        }

        $allStaffRoles = ['admin', 'receptionist', 'housekeeping', 'maintenance'];
        $allowedRoles = empty($roles) ? $allStaffRoles : $roles;

        if (!in_array($user->role, $allowedRoles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'ليس لديك صلاحية للوصول إلى هذا القسم.',
            ], 403);
        }

        return $next($request);
    }
}
