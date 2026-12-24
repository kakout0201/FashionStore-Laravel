<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Dữ liệu mô phỏng cho trợ lý mua sắm. Chạy riêng trên database có sẵn được, chạy lại không nhân đôi. */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__ . '/data/demo_products.php';

        if (Product::where('ProductName', $data['new'][0][1])->exists()) {
            return;
        }

        DB::transaction(function () use ($data) {
            $reviews = [];
            foreach ($data['existing'] as $id => [$description, $comments]) {
                // Chỉ thay mô tả gốc, không đè mô tả admin đã sửa.
                if (Product::whereKey($id)->whereRaw('CHAR_LENGTH(Description) < 60')->update(['Description' => $description])) {
                    $reviews[$id] = $comments;
                }
            }
            foreach ($data['new'] as $row) {
                $reviews[$this->createProduct($row)] = $row[6];
            }

            $this->createReviews($reviews);
            $this->createVouchers();
            $this->createOrderHistory();
        });
    }

    private function createProduct(array $row): int
    {
        [$image, $name, $categoryId, $price, $colors, $description] = $row;
        $id = Product::create([
            'ProductName' => $name, 'Description' => $description, 'BasePrice' => $price,
            'DiscountPercent' => 0, 'CategoryID' => $categoryId, 'IsActive' => true,
        ])->ProductID;

        DB::table('ProductImages')->insert(['ProductID' => $id, 'ImageUrl' => $image, 'IsPrimary' => true]);

        $variants = [];
        foreach ($colors as $color) {
            foreach (range(1, 5) as $size) {
                $variants[] = [
                    'ProductID' => $id, 'ColorID' => $color, 'SizeID' => $size, 'Status' => 'Available',
                    'SKU' => sprintf('P%04d-%02d%02d', $id, $color, $size),
                    // Tồn kho cố định theo công thức, khoảng 1/9 biến thể hết hàng.
                    'Stock' => ($id + $color * 2 + $size) % 9 * 5,
                ];
            }
        }
        DB::table('ProductVariants')->insert($variants);

        return $id;
    }

    private function createReviews(array $reviews): void
    {
        $customers = DB::table('Customers')->where('RoleID', 3)->orderBy('CustomerID')->pluck('CustomerID');
        $rows = [];
        foreach ($reviews as $productId => $comments) {
            foreach ($comments as $i => [$rating, $comment]) {
                $rows[] = [
                    'ProductID' => $productId,
                    'CustomerID' => $customers[($productId * 7 + $i) % $customers->count()],
                    'Rating' => $rating, 'Comment' => $comment,
                    'CreatedAt' => Carbon::create(2026, 10, 1, 9)->addHours($productId * 17 + $i * 101),
                ];
            }
        }
        DB::table('ProductReviews')->insertOrIgnore($rows);
    }

    private function createVouchers(): void
    {
        $vouchers = [
            ['Code' => 'CHAOBAN', 'DiscountType' => 'Percent', 'DiscountValue' => 10, 'MaxDiscount' => 50000],
            ['Code' => 'GIAM50K', 'DiscountType' => 'Fixed', 'DiscountValue' => 50000, 'MinOrderAmount' => 500000],
            ['Code' => 'HETHAN', 'DiscountType' => 'Percent', 'DiscountValue' => 20, 'EndDate' => '2026-08-31 23:59:59'],
            ['Code' => 'HETLUOT', 'DiscountType' => 'Fixed', 'DiscountValue' => 30000, 'UsageLimit' => 100, 'UsedCount' => 100],
            ['Code' => 'SAPTOI', 'DiscountType' => 'Percent', 'DiscountValue' => 15, 'StartDate' => now()->addYear()],
        ];
        foreach ($vouchers as $voucher) {
            Voucher::firstOrCreate(['Code' => $voucher['Code']], $voucher + ['IsActive' => true, 'CreatedAt' => now()]);
        }
    }

    private function createOrderHistory(): void
    {
        $steps = [OrderStatus::Pending, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Completed];
        $rows = [];
        foreach (Order::whereDoesntHave('statusHistories')->get() as $order) {
            $status = $order->statusEnum();
            $path = $status === OrderStatus::Cancelled
                ? [OrderStatus::Pending, OrderStatus::Cancelled]
                : array_slice($steps, 0, (int) array_search($status, $steps, true) + 1);

            foreach ($path as $i => $step) {
                $rows[] = [
                    'OrderID' => $order->OrderID, 'OldStatus' => $i ? $path[$i - 1]->value : null, 'NewStatus' => $step->value,
                    'ChangedBy' => 'System', 'ChangedAt' => $order->OrderDate->copy()->addDays($i)->addHours(9), 'Note' => null,
                ];
            }
        }
        DB::table('OrderStatusHistory')->insert($rows);
    }
}
