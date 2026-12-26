<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_page_views', function (Blueprint $table) {
            $table->timestamp('seen_at')->nullable()->index();
            $table->unsignedInteger('active_seconds')->default(0);
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_key')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64)->nullable();
            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('ms')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
        Schema::table('app_page_views', function (Blueprint $table) {
            $table->dropIndex(['seen_at']);
            $table->dropColumn(['seen_at', 'active_seconds']);
        });
    }
};
