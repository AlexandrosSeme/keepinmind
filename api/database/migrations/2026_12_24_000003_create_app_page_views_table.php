<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_page_views', function (Blueprint $table): void {
            $table->id();
            $table->uuid('session_key');
            $table->string('actor_kind', 16);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('actor_name', 160)->nullable();
            $table->string('actor_email', 160)->nullable();
            $table->string('actor_phone', 40)->nullable();
            $table->string('actor_role', 40)->nullable();
            $table->string('member_code', 40)->nullable();
            $table->string('path', 255);
            $table->string('query', 255)->nullable();
            $table->string('title', 160)->nullable();
            $table->string('referrer', 255)->nullable();
            $table->string('hostname', 120)->nullable();
            $table->string('language', 20)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->string('screen', 24)->nullable();
            $table->string('viewport', 24)->nullable();
            $table->decimal('pixel_ratio', 4, 2)->nullable();
            $table->string('device', 16)->nullable();
            $table->string('os', 40)->nullable();
            $table->string('browser', 40)->nullable();
            $table->boolean('touch')->default(false);
            $table->boolean('standalone')->default(false);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['created_at']);
            $table->index(['session_key', 'created_at']);
            $table->index(['actor_kind', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['member_id', 'created_at']);
            $table->index(['path', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_page_views');
    }
};
