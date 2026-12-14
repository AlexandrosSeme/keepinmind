<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_push_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // 512 chars stays within MySQL's 3072-byte index limit for utf8mb4.
            $table->string('endpoint', 512)->unique();
            $table->string('p256dh');
            $table->string('auth');
            $table->timestamps();
        });

        Schema::create('class_waitlist', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_session_id')->constrained('class_sessions')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['member_id', 'class_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_waitlist');
        Schema::dropIfExists('portal_push_subscriptions');
    }
};
