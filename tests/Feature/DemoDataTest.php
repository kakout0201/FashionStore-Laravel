<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_demo_data_is_complete_and_keeps_original_products(): void
    {
        $original = Product::orderBy('ProductID')->get(['ProductID', 'ProductName', 'BasePrice'])->toArray();
        Product::whereKey(5)->update(['Description' => str_repeat('Mô tả admin tự viết. ', 5)]);

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($original, Product::orderBy('ProductID')->limit(20)->get(['ProductID', 'ProductName', 'BasePrice'])->toArray());
        $this->assertStringStartsWith('Mô tả admin', Product::find(5)->Description);
        $this->assertSame([60, 118, 5], [Product::count(), ProductReview::count(), Voucher::count()]);
        $this->assertTrue(ProductVariant::where('Stock', 0)->exists());

        foreach (Product::with(['productImages', 'productVariants'])->get() as $product) {
            $this->assertFileExists(public_path('Content/img/products/' . $product->primaryImage()->ImageUrl));
            $this->assertGreaterThan(0, $product->productVariants->sum('Stock'), $product->ProductName);
        }
        foreach (Order::with('statusHistories')->get() as $order) {
            $this->assertSame($order->Status, $order->statusHistories->sortBy('HistoryID')->last()->NewStatus);
        }

        $this->seed(DemoDataSeeder::class);
        $this->assertSame([60, 118, 5], [Product::count(), ProductReview::count(), Voucher::count()]);
    }

    public function test_seeding_a_database_that_has_data_changes_nothing(): void
    {
        $this->seed();
        $this->assertSame([20, 50], [Product::count(), Order::count()]);
    }
}
