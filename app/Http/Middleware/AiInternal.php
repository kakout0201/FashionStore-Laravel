<?php

namespace App\Http\Middleware;

use App\Helpers\CustomerSession;
use App\Models\Customer;
use App\Services\ChatContextToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AiInternal
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.ai.secret');
        $context = ChatContextToken::read($request->header('X-Chat-Context'));

        // Secret rỗng nghĩa là chưa cấu hình, phải từ chối chứ không bỏ qua.
        if ($secret === '' || ! hash_equals($secret, (string) $request->bearerToken()) || $context === null) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $customer = $context['customer_id'] ? Customer::find($context['customer_id']) : null;
        CustomerSession::actAs($customer?->IsActive ? $customer : null);

        return $next($request);
    }
}
