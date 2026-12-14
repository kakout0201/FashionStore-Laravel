<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tài khoản tạo từ Google không có mật khẩu nên PasswordHash được phép null.
        Schema::table('Customers', function (Blueprint $table) {
            $table->string('GoogleID', 255)->nullable()->unique('UQ_Customers_GoogleID')->after('Email');
            $table->string('Avatar', 500)->nullable()->after('GoogleID');
            $table->string('PasswordHash', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('Customers', function (Blueprint $table) {
            $table->dropUnique('UQ_Customers_GoogleID');
            $table->dropColumn(['GoogleID', 'Avatar']);
        });

        // Không thể quay lại NOT NULL khi còn tài khoản Google chưa đặt mật khẩu
        \Illuminate\Support\Facades\DB::table('Customers')->whereNull('PasswordHash')->update(['PasswordHash' => '']);

        Schema::table('Customers', function (Blueprint $table) {
            $table->string('PasswordHash', 255)->nullable(false)->change();
        });
    }
};
