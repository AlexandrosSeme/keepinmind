<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional member password for portal sign-in with email + password
        // (only used when the admin enables the email method).
        Schema::table('members', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
        });

        // Devices signed into the member portal. The client generates a
        // persistent device UUID that survives reinstalls less well but is
        // stable per browser install; each login upserts the row. The same
        // device used by two different memberships (family sharing one phone,
        // for instance) is detectable via the shared device_uuid.
        Schema::create('portal_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('device_uuid', 64);
            $table->string('platform', 40)->nullable();
            $table->string('browser', 60)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->unsignedBigInteger('token_id')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->unique(['member_id', 'device_uuid']);
            $table->index('device_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_devices');

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('password');
        });
    }
};
