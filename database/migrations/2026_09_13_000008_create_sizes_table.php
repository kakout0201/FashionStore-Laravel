<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Sizes', function (Blueprint $table) {
            $table->increments('SizeID');
            $table->string('SizeName', 20)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Sizes');
    }
};
