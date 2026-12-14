<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Vouchers', function (Blueprint $table) {
            $table->increments('VoucherID');
            $table->string('Code', 50)->unique();
            // Percent | Fixed
            $table->string('DiscountType', 20)->default('Percent');
            $table->decimal('DiscountValue', 12, 2);
            $table->decimal('MaxDiscount', 12, 2)->nullable();
            $table->decimal('MinOrderAmount', 12, 2)->default(0);
            $table->unsignedInteger('UsageLimit')->nullable();
            $table->unsignedInteger('UsedCount')->default(0);
            $table->dateTime('StartDate')->nullable();
            $table->dateTime('EndDate')->nullable();
            $table->boolean('IsActive')->default(true);
            $table->dateTime('CreatedAt')->useCurrent();
        });

        Schema::table('Orders', function (Blueprint $table) {
            $table->string('VoucherCode', 50)->nullable()->after('ShippingFee');
            $table->decimal('VoucherDiscount', 12, 2)->default(0)->after('VoucherCode');
        });
    }

    public function down(): void
    {
        Schema::table('Orders', function (Blueprint $table) {
            $table->dropColumn(['VoucherCode', 'VoucherDiscount']);
        });

        Schema::dropIfExists('Vouchers');
    }
};
