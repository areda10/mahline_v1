<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_chart_versions', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->string('version_code', 40)->unique();
            $table->string('title', 160);
            $table->string('accounting_model', 16);
            $table->string('status', 20)->default('draft');
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->string('source_title', 255)->nullable();
            $table->text('source_url')->nullable();
            $table->string('source_sha256', 64)->nullable();
            $table->string('source_type', 40)->nullable();
            $table->string('transcribed_by', 120)->nullable();
            $table->string('validated_by', 120)->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->text('validation_evidence')->nullable();
            $table->timestamps();
            $table->index(['accounting_model', 'status'], 'accounting_chart_model_status_idx');
        });

        Schema::create('accounting_chart_accounts', function (Blueprint $table): void {
            $table->ulidPrimary();
            $table->foreignUlid('chart_version_id')
                ->constrained('accounting_chart_versions')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('code', 12);
            $table->string('label_official_fr', 255)->nullable();
            $table->string('label_official_ar', 255)->nullable();
            $table->string('parent_code', 12)->nullable();
            $table->unsignedTinyInteger('hierarchy_level');
            $table->string('account_kind', 32);
            $table->string('normal_balance', 10)->nullable();
            $table->boolean('is_postable')->default(false);
            $table->boolean('is_collective')->default(false);
            $table->string('auxiliary_type', 30)->nullable();
            $table->boolean('operation_split_required')->default(false);
            $table->unsignedSmallInteger('source_page')->nullable();
            $table->string('validation_status', 24)->default('transcribed');
            $table->string('source_hash', 64)->nullable();
            $table->text('accounting_notes')->nullable();
            $table->timestamps();
            $table->unique(['chart_version_id', 'code'], 'accounting_chart_account_code_unique');
            $table->index(['chart_version_id', 'validation_status', 'is_postable'], 'accounting_chart_account_postable_idx');
            $table->index(['chart_version_id', 'parent_code'], 'accounting_chart_account_parent_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_chart_accounts');
        Schema::dropIfExists('accounting_chart_versions');
    }
};
