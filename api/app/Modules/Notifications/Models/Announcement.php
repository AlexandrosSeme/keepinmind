<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const string AUDIENCE_ALL = 'all';

    public const string AUDIENCE_MEMBERS = 'members';

    public const string AUDIENCE_STAFF = 'staff';

    public const string KIND_WELCOME = 'welcome';

    protected $fillable = ['title', 'body', 'audience', 'kind', 'audiences', 'recipient_count', 'is_active', 'published_at', 'expires_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'audiences' => 'array',
            'recipient_count' => 'integer',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Identity\Models\User::class, 'created_by');
    }
}
