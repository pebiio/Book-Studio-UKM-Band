<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor_name',
        'action',
        'description',
    ];

    public static function record(?User $user, string $action, string $description): void
    {
        static::create([
            'user_id' => $user?->id,
            'actor_name' => $user ? "{$user->full_name} ({$user->role})" : 'SYSTEM',
            'action' => $action,
            'description' => $description,
        ]);
    }
}
