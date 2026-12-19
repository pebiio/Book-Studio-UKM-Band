<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'user_name',
        'nim',
        'whatsapp',
        'booking_date',
        'start_time',
        'end_time',
        'duration_hours',
        'participants',
        'booking_purpose',
        'custom_purpose_description',
        'notes',
        'booking_status',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'created_by_role',
        'created_by',
        'booking_source',
        'qr_token',
        'check_in_status',
        'check_in_time',
        'checked_in_by',
        'check_out_status',
        'check_out_time',
        'checked_out_by',
        'checkout_notes',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'check_in_time' => 'datetime',
            'check_out_time' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function equipment()
    {
        return $this->belongsToMany(Inventory::class, 'booking_equipment');
    }

    public function assignedStaff()
    {
        return $this->belongsToMany(User::class, 'booking_staff', 'booking_id', 'staff_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function checkerIn()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkerOut()
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function canBeCancelled(): bool
    {
        if (!in_array($this->booking_status, ['PENDING', 'CONFIRMED'], true)) {
            return false;
        }
        $deadline = Carbon::parse($this->booking_date->format('Y-m-d'), 'Asia/Jakarta')
            ->subDay()
            ->setTime(17, 0, 0);

        return Carbon::now('Asia/Jakarta')->lte($deadline);
    }

    public function timeRangeLabel(): string
    {
        return substr($this->start_time, 0, 5) . ' - ' . substr($this->end_time, 0, 5);
    }
}
