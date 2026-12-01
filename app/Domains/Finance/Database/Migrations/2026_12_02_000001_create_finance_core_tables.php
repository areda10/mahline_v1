<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_invoice_sequences', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id');
            $table->unsignedSmallInteger('sequence_year');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['cooperative_id', 'sequence_year'], 'finance_invoice_sequence_unique');
        });

        Schema::create('finance_invoices', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('order_id')->index();
            $table->ulid('cooperative_order_id')->unique();
            $table->ulid('cooperative_id')->index();
            $table->ulid('customer_id')->index();
            $table->string('number', 32);
            $table->string('currency', 3)->default('MAD');
            $table->string('status', 20)->default('issued');
            $table->decimal('items_subtotal', 14, 2);
            $table->decimal('delivery_fee', 14, 2);
            $table->decimal('grand_total', 14, 2);
            $table->json('snapshot');
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->index(['customer_id', 'order_id']);
            $table->index(['cooperative_id', 'issued_at']);
            $table->unique(['cooperative_id', 'number'], 'finance_invoice_cooperative_number_unique');
        });

        Schema::create('finance_invoice_lines', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('invoice_id')->index();
            $table->json('snapshot');
            $table->decimal('quantity', 14, 3);
            $table->string('unit', 30);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('finance_invoice_email_dispatches', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('invoice_id')->unique();
            $table->timestamp('queued_at');
            $table->timestamps();
        });

        Schema::create('finance_cod_receipts', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('order_id')->index();
            $table->ulid('cooperative_order_id')->nullable()->index();
            $table->ulid('customer_id')->index();
            $table->string('receipt_type', 20);
            $table->string('number', 40)->unique();
            $table->string('final_key', 26)->nullable()->unique();
            $table->string('currency', 3)->default('MAD');
            $table->decimal('amount', 14, 2);
            $table->json('snapshot');
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->unique(['cooperative_order_id', 'receipt_type'], 'finance_receipt_suborder_type_unique');
            $table->index(['order_id', 'receipt_type'], 'finance_receipt_order_type_idx');
        });

        Schema::create('finance_cod_receipt_allocations', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('receipt_id')->index();
            $table->ulid('cooperative_order_id');
            $table->ulid('cooperative_id');
            $table->decimal('amount', 14, 2);
            $table->json('snapshot')->nullable();
            $table->timestamps();
            $table->unique(['receipt_id', 'cooperative_order_id'], 'finance_receipt_allocation_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_cod_receipt_allocations');
        Schema::dropIfExists('finance_cod_receipts');
        Schema::dropIfExists('finance_invoice_email_dispatches');
        Schema::dropIfExists('finance_invoice_lines');
        Schema::dropIfExists('finance_invoices');
        Schema::dropIfExists('finance_invoice_sequences');
    }
};
