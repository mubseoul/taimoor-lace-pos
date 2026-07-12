<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name')->default('Taimoor Lace');
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->decimal('tax_rate', 5, 2)->default(5);
            $table->decimal('low_stock_threshold', 8, 1)->default(10);
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedInteger('discount_amount')->default(0)->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('discount_amount');
        });

        Schema::dropIfExists('shop_settings');
    }
};
