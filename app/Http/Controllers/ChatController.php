<?php

namespace App\Http\Controllers;

use App\Helpers\CustomerSession;
use App\Models\Category;
use App\Models\CategoryGroup;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Services\CartService;
use App\Services\ChatContextToken;
use GuzzleHttp\Psr7\Exception\TimeoutException;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChatController extends Controller
{
    private const PER_MINUTE = 10;
    private const PER_DAY = 50;
    private const PER_DAY_IP = 100;
    private const PING_SECONDS = 10;

    /** Proxy SSE: trình duyệt không bao giờ gọi thẳng AI service. */
    public function stream(Request $request, CartService $cartService)
    {
        $input = $request->validate([
            'message' => 'required|string|max:500',
            'history' => 'nullable|array|max:6',
            'history.*.role' => 'required|in:user,assistant',
            'history.*.text' => 'required|string|max:1000',
        ]);

        if ($message = $this->overLimit($request)) {
            return response()->json(['message' => $message], 429);
        }

        $payload = [
            'message' => $input['message'],
            'history' => array_map(fn ($turn) => ['role' => $turn['role'], 'text' => $turn['text']], array_values($input['history'] ?? [])),
            'facets' => [
                'groups' => CategoryGroup::orderBy('GroupID')->pluck('GroupName'),
                'categories' => Category::orderBy('CategoryID')->pluck('CategoryName'),
                'colors' => Color::orderBy('ColorID')->pluck('ColorName'),
                'sizes' => Size::orderBy('SizeID')->pluck('SizeName'),
            ],
            'promo_percent' => $cartService->discountPercentToday(),
        ];
        $token = ChatContextToken::issue(CustomerSession::id());

        return response()->stream(fn () => $this->relay($payload, $token), 200, [
            'Content-Type' => 'text/event-stream; charset=utf-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /** Thẻ sản phẩm dựng từ DB, nên tên, giá và tồn kho không đi qua LLM. */
    public function products(Request $request)
    {
        $ids = array_slice(array_filter(explode(',', (string) $request->query('ids')), 'ctype_digit'), 0, 5);

        $products = Product::where('IsActive', true)->whereIn('ProductID', $ids)
            ->whereHas('productVariants', fn ($q) => $q->where('Stock', '>', 0)->where('Status', 'Available'))
            ->with(['productImages', 'productVariants' => fn ($q) => $q->where('Stock', '>', 0)->where('Status', 'Available')->with(['color', 'size'])])
            ->get()
            ->sortBy(fn (Product $product) => array_search((string) $product->ProductID, $ids, true));

        return view('partials.chat-products', ['products' => $products]);
    }

    private function relay(array $payload, string $token): void
    {
        try {
            throw_if(blank(config('services.ai.secret')), \RuntimeException::class, 'AI_INTERNAL_SECRET chưa được cấu hình.');

            $body = Http::withToken(config('services.ai.secret'))
                ->withHeaders(['X-Chat-Context' => $token])
                ->withOptions(['stream' => true, 'read_timeout' => self::PING_SECONDS])
                ->connectTimeout(3)->timeout(50)
                ->post(config('services.ai.url') . '/v1/chat', $payload)
                ->throw()
                ->toPsrResponse()->getBody();

            // Khách đóng tab thì dừng đọc, kết nối đóng và AI service hủy lời gọi LLM.
            $deadline = microtime(true) + 50;
            while (! $body->eof() && ! connection_aborted()) {
                // Đọc theo dòng: read(2048) chờ gom đủ 2048 byte nên chữ không chảy dần.
                try {
                    $line = Utils::readLine($body);
                    throw_if($line === '' && ! $body->eof(), \RuntimeException::class, 'AI service ngừng phản hồi giữa chừng.');
                } catch (TimeoutException $e) {
                    throw_if(microtime(true) > $deadline, $e);
                    $line = ": ping\n\n"; // PHP chỉ biết khách đã đóng tab khi ghi ra. Trình duyệt bỏ qua dòng này.
                }
                $this->emit($line);
            }
        } catch (Throwable $e) {
            report($e);
            $this->emit('event: error' . "\n" . 'data: ' . json_encode([
                'code' => 'unavailable',
                'text' => 'Trợ lý đang tạm nghỉ. Bạn vẫn có thể xem và mua hàng như bình thường.',
            ], JSON_UNESCAPED_UNICODE) . "\n\n");
        }
    }

    private function emit(string $chunk): void
    {
        echo $chunk;
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }

    private function overLimit(Request $request): ?string
    {
        $who = CustomerSession::id() ?? $request->ip();
        $limits = [
            ["chat-minute:$who", self::PER_MINUTE, 60, 'Bạn nhắn hơi nhanh. Vui lòng chờ một phút rồi thử lại.'],
            ["chat-day:$who", self::PER_DAY, 86400, 'Bạn đã dùng hết lượt chat hôm nay. Hẹn gặp lại bạn ngày mai.'],
            // Chặn một người đăng xuất hoặc tạo nhiều tài khoản để dùng hết phần của cả shop.
            ['chat-day-ip:' . $request->ip(), self::PER_DAY_IP, 86400, 'Bạn đã dùng hết lượt chat hôm nay. Hẹn gặp lại bạn ngày mai.'],
            ['chat-day-all', config('services.ai.daily_limit'), 86400, 'Trợ lý đã hết lượt trả lời hôm nay. Bạn vẫn có thể xem và mua hàng như bình thường.'],
        ];

        foreach ($limits as [$key, $max, , $message]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return $message;
            }
        }
        foreach ($limits as [$key, , $seconds]) {
            RateLimiter::hit($key, $seconds);
        }

        return null;
    }
}
