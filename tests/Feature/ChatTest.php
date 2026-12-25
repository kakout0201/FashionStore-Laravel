<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ChatContextToken;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Response as PsrResponse;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const SECRET = 'test-internal-secret';

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.ai.secret' => self::SECRET, 'services.ai.url' => 'http://ai.test', 'services.ai.daily_limit' => 1000]);
        $this->customer = Customer::where('UserName', 'nguyenvana')->firstOrFail();
        Http::preventStrayRequests();
    }

    public function test_proxy_streams_events_and_sends_identity_only_as_token(): void
    {
        Http::fake(['ai.test/*' => Http::response("event: delta\ndata: {\"text\":\"Chào\"}\n\nevent: done\ndata: {}\n\n")]);

        $response = $this->withSession(['CustomerID' => $this->customer->CustomerID])->postJson('/Chat/Stream', [
            'message' => 'chào shop', 'customer_id' => 99, 'facets' => ['colors' => ['bịa']],
            'history' => [['role' => 'user', 'text' => 'hi', 'customer_id' => 99]],
        ])->assertOk();

        $this->assertStringStartsWith('text/event-stream', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('"Chào"', $response->streamedContent());

        Http::assertSent(function ($request) {
            $this->assertSame('Bearer ' . self::SECRET, $request->header('Authorization')[0]);
            $this->assertSame($this->customer->CustomerID, ChatContextToken::read($request->header('X-Chat-Context')[0])['customer_id']);
            $this->assertStringNotContainsString('customer_id', $request->body());
            $this->assertContains('Đen', $request['facets']['colors']);
            $this->assertNotContains('bịa', $request['facets']['colors']);

            return true;
        });
    }

    public function test_proxy_reports_a_friendly_error_when_the_ai_service_fails(): void
    {
        Http::fake(['ai.test/*' => fn () => throw new ConnectionException('refused: http://ai.test')]);
        $down = $this->postJson('/Chat/Stream', ['message' => 'áo thun'])->assertOk()->streamedContent();
        $this->assertStringContainsString('event: error', $down);
        $this->assertStringContainsString('tạm nghỉ', $down);
        $this->assertStringNotContainsString('ai.test', $down);

        config(['services.ai.secret' => null]);
        $this->assertStringContainsString('event: error', $this->postJson('/Chat/Stream', ['message' => 'áo thun'])->streamedContent());
        $this->get('/Product/Index')->assertOk()->assertSee('chatPanel');
    }

    public function test_proxy_validates_input_and_limits_messages(): void
    {
        Http::fake(['ai.test/*' => Http::response("event: done\ndata: {}\n\n")]);

        $this->postJson('/Chat/Stream', ['message' => str_repeat('a', 501)])->assertUnprocessable();
        $this->postJson('/Chat/Stream', ['message' => 'a', 'history' => array_fill(0, 7, ['role' => 'user', 'text' => 'a'])])->assertUnprocessable();
        $this->postJson('/Chat/Stream', ['message' => 'a', 'history' => [['role' => 'system', 'text' => 'a']]])->assertUnprocessable();

        $this->postJson('/Chat/Stream', ['message' => " \u{200b}\u{00a0} "])->assertUnprocessable();

        // Tin không hợp lệ không bị trừ lượt.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/Chat/Stream', ['message' => 'a'])->assertOk();
        }
        $this->postJson('/Chat/Stream', ['message' => 'a'])->assertTooManyRequests();

        config(['services.ai.daily_limit' => 10]);
        $this->withSession(['CustomerID' => $this->customer->CustomerID])->postJson('/Chat/Stream', ['message' => 'a'])->assertTooManyRequests();
    }

    public function test_product_cards_come_from_the_database_and_skip_unavailable_products(): void
    {
        Product::whereKey(2)->update(['IsActive' => false]);
        ProductVariant::where('ProductID', 3)->update(['Stock' => 0]);
        ProductVariant::where(['ProductID' => 1, 'ColorID' => 1, 'SizeID' => 1])->update(['Stock' => 0]);
        $name = fn (int $id) => Product::find($id)->ProductName;

        $this->get('/Chat/Products?ids=4,1,2,3,999999,abc')->assertOk()
            ->assertSeeInOrder([$name(4), $name(1)])
            ->assertSee(vnd(Product::find(1)->BasePrice))
            ->assertDontSee($name(2))->assertDontSee($name(3));

        $this->get('/Chat/Products?ids=1')->assertSee('Đen, M<', false)->assertDontSee('Đen, S<', false);
    }

    public function test_add_to_cart_answers_json_for_the_chat_widget(): void
    {
        $variant = ProductVariant::where('ProductID', 1)->where('Stock', '>', 0)->firstOrFail();
        $body = ['ProductID' => 1, 'ColorId' => $variant->ColorID, 'SizeId' => $variant->SizeID, 'Quantity' => 1];

        $this->postJson('/Cart/AddToCart', $body)->assertOk()->assertJsonPath('cartCount', 1);
        $this->postJson('/Cart/AddToCart', ['Quantity' => 100000] + $body)->assertUnprocessable();
        $this->post('/Cart/AddToCart', $body)->assertRedirect(route('product.index'));
    }

    public function test_stalled_ai_service_ends_with_an_error_instead_of_hanging(): void
    {
        $stalled = FnStream::decorate(Utils::streamFor(''), ['eof' => fn () => false, 'read' => fn () => '']);
        Http::fake(['ai.test/*' => fn () => Create::promiseFor(new PsrResponse(200, [], $stalled))]);

        $this->assertStringContainsString('unavailable', $this->postJson('/Chat/Stream', ['message' => 'áo'])->assertOk()->streamedContent());
    }

    public function test_logging_in_does_not_reset_the_daily_limit_of_an_address(): void
    {
        Http::fake(['ai.test/*' => Http::response("event: done\ndata: {}\n\n")]);
        RateLimiter::increment('chat-day-ip:127.0.0.1', 86400, 99);

        $this->postJson('/Chat/Stream', ['message' => 'a'])->assertOk();
        $this->withSession(['CustomerID' => $this->customer->CustomerID])->postJson('/Chat/Stream', ['message' => 'a'])->assertTooManyRequests();
    }

    public function test_silent_ai_service_is_pinged_so_a_closed_tab_is_noticed(): void
    {
        $reads = ['', ...str_split("event: done\n")]; // Đọc rỗng kèm timed_out là cách PHP báo hết giờ chờ.
        $body = FnStream::decorate(Utils::streamFor(''), [
            'eof' => function () use (&$reads) { return $reads === []; },
            'read' => function () use (&$reads) { return array_shift($reads); },
            'getMetadata' => fn () => true,
        ]);
        Http::fake(['ai.test/*' => fn () => Create::promiseFor(new PsrResponse(200, [], $body))]);

        $this->assertSame(": ping\n\nevent: done\n", $this->postJson('/Chat/Stream', ['message' => 'áo'])->assertOk()->streamedContent());
    }
}
