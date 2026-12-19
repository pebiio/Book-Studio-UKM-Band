<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'user_code',
        'full_name',
        'email',
        'nim',
        'whatsapp',
        'password',
        'role',
        'account_status',
        'created_by',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function shifts()
    {
        return $this->hasMany(Shift::class, 'staff_id');
    }

    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function isStaff(): bool
    {
        return $this->role === 'STAFF';
    }

    public function isActive(): bool
    {
        return $this->account_status === 'ACTIVE';
    }

    public function hasAnyTransactions(): bool
    {
        return $this->bookings()->exists()
            || Booking::where('created_by', $this->id)->exists()
            || Booking::where('approved_by', $this->id)->exists()
            || Booking::where('rejected_by', $this->id)->exists()
            || Booking::where('checked_in_by', $this->id)->exists()
            || $this->shifts()->exists();
    }
}
