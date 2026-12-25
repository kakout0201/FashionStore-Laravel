<?php

namespace Database\Seeders;

use App\Helpers\PasswordHasher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    // Hash trong file SQL gốc là hex giả nên cần hash lại bằng PasswordHasher để đăng nhập được.
    private const DEFAULT_PASSWORD = '123456';

    public function run(): void
    {
        // Docker chạy seeder mỗi lần khởi động: nạp trọn vẹn hoặc không nạp gì, và không nạp lần hai.
        if (DB::table('Roles')->exists()) {
            return;
        }

        // File SQL gọi thẳng ID từ 1. Lần nạp trước hỏng thì rollback không trả lại bộ đếm ID.
        foreach (Schema::getTables(DB::getDatabaseName()) as $table) {
            DB::statement("ALTER TABLE `{$table['name']}` AUTO_INCREMENT = 1");
        }

        DB::transaction(fn () => $this->seed());
    }

    private function seed(): void
    {
        DB::table('Roles')->insert([
            ['RoleID' => 1, 'RoleName' => 'Admin'],
            ['RoleID' => 2, 'RoleName' => 'Nhân viên'],
            ['RoleID' => 3, 'RoleName' => 'Khách hàng'],
        ]);

        DB::unprepared(file_get_contents(database_path('seeders/sql/fashionstore_data.sql')));

        DB::table('Customers')->update(['RoleID' => 3]);
        DB::table('Customers')->orderBy('CustomerID')->pluck('CustomerID')->each(function ($id) {
            DB::table('Customers')->where('CustomerID', $id)
                ->update(['PasswordHash' => PasswordHasher::hashPassword(self::DEFAULT_PASSWORD)]);
        });

        $adminId = DB::table('Customers')->insertGetId([
            'UserName' => 'admin',
            'PasswordHash' => PasswordHasher::hashPassword(self::DEFAULT_PASSWORD),
            'Email' => 'admin@fashionstore.vn',
            'IsActive' => true,
            'RoleID' => 1,
        ]);
        DB::table('CustomerProfile')->insert(['ProfileID' => $adminId, 'FullName' => 'Quản trị viên']);

        DB::statement('
            UPDATE Orders SET TotalAmount = IFNULL((
                SELECT SUM(d.Quantity * d.Price * (1 - d.DiscountPercent / 100.0))
                FROM OrderDetails d
                WHERE d.OrderID = Orders.OrderID
            ), 0)
        ');

        DB::statement("
            UPDATE ProductVariants
            SET SKU = CONCAT('P', LPAD(ProductID, 4, '0'), '-', LPAD(ColorID, 2, '0'), LPAD(SizeID, 2, '0'))
        ");

        // Test cũ dựa trên đúng 20 sản phẩm gốc, test cần dữ liệu demo thì tự gọi DemoDataSeeder.
        if (! app()->environment('testing')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
