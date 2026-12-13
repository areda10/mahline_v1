<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cooperative_members', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('cooperative_id');
            $table->string('member_number', 40);
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->string('telephone', 40)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('status', 24)->default('pending');
            $table->date('requested_on')->nullable();
            $table->date('admitted_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->string('status_reason', 500)->nullable();
            $table->ulid('created_by')->nullable();
            $table->ulid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('cooperative_id', 'coop_members_coop_fk')->references('id')->on('cooperatives')->restrictOnDelete();
            $table->foreign('created_by', 'coop_members_created_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by', 'coop_members_updated_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->unique(['cooperative_id', 'member_number'], 'coop_members_number_unique');
            $table->index(['cooperative_id', 'status'], 'coop_members_status_index');
            $table->index(['cooperative_id', 'last_name', 'first_name'], 'coop_members_name_index');
        });

        Schema::create('cooperative_member_status_histories', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('cooperative_member_id');
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);
            $table->string('reason', 500)->nullable();
            $table->ulid('changed_by')->nullable();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->foreign('cooperative_member_id', 'coop_member_history_member_fk')->references('id')->on('cooperative_members')->restrictOnDelete();
            $table->foreign('changed_by', 'coop_member_history_changed_by_fk')->references('id')->on('users')->nullOnDelete();
            $table->index(['cooperative_member_id', 'changed_at'], 'coop_member_history_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cooperative_member_status_histories');
        Schema::dropIfExists('cooperative_members');
    }
};
