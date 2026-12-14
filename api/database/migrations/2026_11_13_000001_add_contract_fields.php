<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the fields and the entrance-log model required by the legacy Melos
 * data contract (see backup/schema.json + backup/README.md) without changing
 * any existing column or response field.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // Card cancelled / reported lost -> entry is rejected at check-in.
            $table->boolean('card_lost')->default(false)->after('status');

            // The phone number is the member-portal login identifier, so it
            // must be unique when present (nullable numbers stay allowed).
            $table->unique('phone');
        });

        Schema::table('membership_plans', function (Blueprint $table) {
            // subscription | hourly | kids (legacy package category).
            $table->string('category', 20)->default('subscription')->after('name');
            $table->index('category');
        });

        Schema::table('payments', function (Blueprint $table) {
            // completed | pending | failed.
            $table->string('status', 20)->default('completed')->after('type');
            $table->index('status');
        });

        Schema::table('invoices', function (Blueprint $table) {
            // Last time the member was contacted about this debt.
            $table->date('last_contact')->nullable()->after('due_date');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_sign_in_at')->nullable()->after('email_verified_at');
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            // class | personal_training | appointment | event.
            $table->string('type', 30)->default('class')->after('class_type_id');
            // Free-text title for personal training / appointments / events,
            // which do not necessarily belong to a class type.
            $table->string('title', 160)->nullable()->after('type');
            $table->text('description')->nullable()->after('title');
            $table->string('color', 20)->nullable()->after('capacity');
            $table->index('type');

            // Non-class sessions (personal training, appointments, events)
            // are not attached to a group class type.
            $table->foreignId('class_type_id')->nullable()->change();
        });

        Schema::table('class_bookings', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('status');
        });

        // Insert-only audit trail of every check-in attempt, including the
        // rejected ones (expired membership, cancelled card, unknown code).
        Schema::create('entrance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->string('member_name')->nullable();
            $table->string('member_phone', 40)->nullable();
            $table->string('member_status', 20)->nullable();
            $table->string('validation_status', 20);
            $table->string('validation_message', 255)->nullable();
            $table->string('entrance_type', 20);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['member_id', 'created_at']);
            $table->index(['validation_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entrance_logs');

        Schema::table('class_bookings', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'title', 'description', 'color']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_sign_in_at');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('last_contact');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });

        Schema::table('membership_plans', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn('card_lost');
        });
    }
};
