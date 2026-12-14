<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Orders', function (Blueprint $table) {
            $table->string('PaymentStatus', 20)->default('Unpaid')->after('PaymentMethod'); // Unpaid, Paid
            $table->dateTime('PaidAt')->nullable()->after('PaymentStatus');
            $table->string('TransactionCode', 50)->nullable()->after('PaidAt');
        });
    }

    public function down(): void
    {
        Schema::table('Orders', function (Blueprint $table) {
            $table->dropColumn(['PaymentStatus', 'PaidAt', 'TransactionCode']);
        });
    }
};
