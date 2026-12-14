<?php

namespace App\Http\Middleware;

use App\Helpers\CustomerSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthorize
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! CustomerSession::check()) {
            return $this->wantsJson($request)
                ? response()->json(['success' => false, 'message' => 'Vui lòng đăng nhập.'], 401)
                : redirect()->route('account.login');
        }

        if (! CustomerSession::isAdmin()) {
            return $this->wantsJson($request)
                ? response()->json(['success' => false, 'message' => 'Bạn không có quyền truy cập.'], 403)
                : redirect()->route('home.index')->with('Error', 'Bạn không có quyền truy cập trang quản lý.');
        }

        return $next($request);
    }

    private function wantsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }
}
