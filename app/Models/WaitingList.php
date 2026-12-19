<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitingList extends Model
{
    protected $fillable = [
        'user_id',
        'user_name',
        'email',
        'whatsapp',
        'requested_date',
        'start_time',
        'end_time',
        'notes',
        'status',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'notified_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
