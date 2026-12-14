<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ProductReviews', function (Blueprint $table) {
            $table->increments('ReviewID');
            $table->unsignedInteger('ProductID');
            $table->unsignedInteger('CustomerID');
            $table->unsignedTinyInteger('Rating');
            $table->text('Comment')->nullable();
            $table->dateTime('CreatedAt')->useCurrent();

            $table->unique(['ProductID', 'CustomerID']);
            $table->foreign('ProductID')->references('ProductID')->on('Products')->cascadeOnDelete();
            $table->foreign('CustomerID')->references('CustomerID')->on('Customers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ProductReviews');
    }
};
