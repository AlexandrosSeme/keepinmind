<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedInteger('price_cents');
            $table->decimal('vat_rate', 5, 2)->default(24.00);
            $table->unsignedSmallInteger('freeze_days_allowed')->default(0);
            $table->unsignedSmallInteger('visits_included')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('membership_plans');
            $table->string('status', 20)->default('pending');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->unsignedInteger('price_cents');
            $table->decimal('vat_rate', 5, 2);
            $table->date('frozen_at')->nullable();
            $table->unsignedSmallInteger('freeze_days_used')->default(0);
            $table->date('cancelled_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'ends_at']);
            $table->index(['member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
    }
};
