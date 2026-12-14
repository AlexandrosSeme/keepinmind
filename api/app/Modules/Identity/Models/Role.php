<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;

    public const string ADMIN = 'admin';

    public const string MANAGER = 'manager';

    public const string RECEPTIONIST = 'receptionist';

    public const string TRAINER = 'trainer';

    public const string MEMBER = 'member';

    protected $fillable = ['name', 'slug', 'label'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }
}
