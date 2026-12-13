<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_carts', function (Blueprint $table): void {
            // Logical Identity reference: no cross-domain foreign key.
            $table->ulid('direct_checkout_customer_id')->nullable()->after('customer_id');
            $table->index(
                ['direct_checkout_customer_id', 'expires_at', 'merged_into_cart_id'],
                'sales_carts_direct_owner_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::table('sales_carts', function (Blueprint $table): void {
            $table->dropIndex('sales_carts_direct_owner_idx');
            $table->dropColumn('direct_checkout_customer_id');
        });
    }
};
