<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_accounts', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->string('name', 120);
            $table->string('account_type', 20);
            $table->string('currency', 3)->default('MAD');
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->decimal('current_balance', 14, 2)->default(0);
            $table->string('institution_name', 160)->nullable();
            $table->string('account_reference', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->ulid('created_by')->nullable()->index();
            $table->ulid('updated_by')->nullable()->index();
            $table->timestamps();
            $table->unique(['cooperative_id', 'name'], 'treasury_accounts_coop_name_unique');
            $table->index(['cooperative_id', 'account_type', 'is_active'], 'treasury_accounts_scope_type_idx');
        });

        Schema::create('treasury_categories', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->string('category_type', 20);
            $table->boolean('is_active')->default(true);
            $table->ulid('created_by')->nullable()->index();
            $table->timestamps();
            $table->unique(['cooperative_id', 'category_type', 'slug'], 'treasury_categories_scope_slug_unique');
            $table->index(['cooperative_id', 'category_type', 'is_active'], 'treasury_categories_scope_type_idx');
        });

        Schema::create('treasury_transfers', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->ulid('source_account_id')->index();
            $table->ulid('destination_account_id')->index();
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('MAD');
            $table->string('status', 20)->default('draft');
            $table->string('description', 500)->nullable();
            $table->date('occurred_on');
            $table->ulid('debit_transaction_id')->nullable()->index();
            $table->ulid('credit_transaction_id')->nullable()->index();
            $table->ulid('created_by')->nullable()->index();
            $table->ulid('posted_by')->nullable()->index();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->index(['cooperative_id', 'occurred_on'], 'treasury_transfers_scope_date_idx');
        });

        Schema::create('treasury_transactions', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->ulid('cooperative_id')->index();
            $table->ulid('account_id')->index();
            $table->ulid('category_id')->nullable()->index();
            $table->ulid('transfer_id')->nullable()->index();
            $table->string('transaction_type', 20);
            $table->string('status', 20)->default('draft');
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('MAD');
            $table->date('occurred_on');
            $table->string('description', 500)->nullable();
            $table->string('source_type', 80)->nullable();
            $table->string('source_id', 100)->nullable();
            $table->string('idempotency_key', 160)->nullable()->unique();
            $table->ulid('reversal_of_id')->nullable()->index();
            $table->string('reversal_reason', 500)->nullable();
            $table->decimal('balance_before', 14, 2)->nullable();
            $table->decimal('balance_after', 14, 2)->nullable();
            $table->ulid('created_by')->nullable()->index();
            $table->ulid('posted_by')->nullable()->index();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->index(['cooperative_id', 'account_id', 'occurred_on'], 'treasury_transactions_account_date_idx');
            $table->index(['cooperative_id', 'transaction_type', 'status'], 'treasury_transactions_scope_type_status_idx');
            $table->index(['source_type', 'source_id'], 'treasury_transactions_source_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_transactions');
        Schema::dropIfExists('treasury_transfers');
        Schema::dropIfExists('treasury_categories');
        Schema::dropIfExists('treasury_accounts');
    }
};
