<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('express_premium_type', 20)->nullable()->after('price_per_kg');
            $table->decimal('express_premium_rate', 10, 2)->default(0)->after('express_premium_type');
            $table->decimal('express_premium_amount', 10, 2)->default(0)->after('express_premium_rate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'express_premium_type',
                'express_premium_rate',
                'express_premium_amount',
            ]);
        });
    }
};
