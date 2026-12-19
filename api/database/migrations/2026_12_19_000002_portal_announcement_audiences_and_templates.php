<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->json('audiences')->nullable()->after('audience');
            $table->unsignedInteger('recipient_count')->nullable()->after('audiences');
        });

        Schema::create('announcement_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('title', 160);
            $table->text('body');
            $table->json('audiences')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_templates');

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['audiences', 'recipient_count']);
        });
    }
};
