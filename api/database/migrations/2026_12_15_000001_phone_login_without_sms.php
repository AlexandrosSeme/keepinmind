<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Member sign-in is the phone number on the list. An SMS code stays
 * available, but it is off unless the gym turns portal.phone_otp back on.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')->where('key', 'portal.phone_otp')->update(['value' => '0']);
        Cache::forget('settings.all');
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')->where('key', 'portal.phone_otp')->update(['value' => '1']);
        Cache::forget('settings.all');
    }
};
