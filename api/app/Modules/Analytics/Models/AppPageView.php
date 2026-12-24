<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

class AppPageView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'session_key',
        'actor_kind',
        'user_id',
        'member_id',
        'actor_name',
        'actor_email',
        'actor_phone',
        'actor_role',
        'member_code',
        'actor_profile',
        'path',
        'query',
        'title',
        'referrer',
        'hostname',
        'language',
        'timezone',
        'screen',
        'viewport',
        'pixel_ratio',
        'device',
        'os',
        'browser',
        'touch',
        'standalone',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'touch' => 'boolean',
            'standalone' => 'boolean',
            'pixel_ratio' => 'float',
            'actor_profile' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
