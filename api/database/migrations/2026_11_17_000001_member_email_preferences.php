<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->boolean('email_enabled')->default(true)->after('user_id');
            $table->timestamp('email_opted_out_at')->nullable()->after('email_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->dropColumn(['email_enabled', 'email_opted_out_at']);
        });
    }
};
