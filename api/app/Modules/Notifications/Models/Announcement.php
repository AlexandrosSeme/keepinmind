<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use HasFactory;

    public const string AUDIENCE_ALL = 'all';

    public const string AUDIENCE_MEMBERS = 'members';

    public const string AUDIENCE_STAFF = 'staff';

    protected $fillable = ['title', 'body', 'audience', 'audiences', 'recipient_count', 'is_active', 'published_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'audiences' => 'array',
            'recipient_count' => 'integer',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Identity\Models\User::class, 'created_by');
    }
}
