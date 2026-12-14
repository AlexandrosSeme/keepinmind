<?php

declare(strict_types=1);

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassWaitlist extends Model
{
    protected $table = 'class_waitlist';

    protected $fillable = ['member_id', 'class_session_id'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Members\Models\Member::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Classes\Models\ClassSession::class, 'class_session_id');
    }
}
