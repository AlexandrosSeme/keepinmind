<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncementTemplate extends Model
{
    protected $fillable = ['name', 'title', 'body', 'audiences', 'created_by'];

    protected function casts(): array
    {
        return [
            'audiences' => 'array',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Identity\Models\User::class, 'created_by');
    }
}
