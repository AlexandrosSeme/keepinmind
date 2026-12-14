<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('member_code', 12)->unique();
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->string('email', 255)->nullable()->unique();
            $table->string('phone', 40)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active');
            $table->date('joined_at');
            $table->string('card_number', 40)->nullable()->unique();
            $table->string('photo_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'joined_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
