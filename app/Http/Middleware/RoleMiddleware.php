<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $role): Response
    {
        // 1️⃣ تأكد إنو المستخدم مسجّل دخول
        if (!$request->user()) {
            return response()->json([
                'message' => 'Unauthenticated'
            ], 401);
        }

        // 2️⃣ تحقق من الدور (role)
        if ($request->user()->role !== $role) {
            return response()->json([
                'message' => 'Unauthorized: you do not have permission'
            ], 403);
        }

        // 3️⃣ إذا كل شي تمام، كمل الطلب
        return $next($request);
    }
}
