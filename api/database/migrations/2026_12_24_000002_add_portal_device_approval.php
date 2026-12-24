<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal_devices', function (Blueprint $table) {
            $table->string('model', 80)->nullable()->after('browser');
            $table->string('label', 120)->nullable()->after('model');
            $table->string('status', 20)->default('pending')->after('label');
            $table->timestamp('approved_at')->nullable()->after('status');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });

        // Phones that already signed in before reception approval existed
        // stay usable, so current members are not locked out.
        DB::table('portal_devices')->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('portal_devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['model', 'label', 'status', 'approved_at']);
        });
    }
};
