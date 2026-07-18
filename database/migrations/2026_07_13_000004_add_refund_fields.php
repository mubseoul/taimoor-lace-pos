<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('status', 20)->default('completed')->after('payment_method');
            $table->unsignedInteger('refunded_amount')->default(0)->after('status');
            $table->timestamp('refunded_at')->nullable()->after('refunded_amount');
            $table->string('refund_note', 255)->nullable()->after('refunded_at');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('refunded_qty', 8, 1)->default(0)->after('line_total');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['status', 'refunded_amount', 'refunded_at', 'refund_note']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('refunded_qty');
        });
    }
};
