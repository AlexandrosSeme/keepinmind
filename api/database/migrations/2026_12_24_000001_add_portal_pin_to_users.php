<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('portal_pin')->nullable()->after('password');
            $table->unsignedTinyInteger('portal_pin_attempts')->default(0)->after('portal_pin');
            $table->timestamp('portal_pin_locked_until')->nullable()->after('portal_pin_attempts');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['portal_pin', 'portal_pin_attempts', 'portal_pin_locked_until']);
        });
    }
};
