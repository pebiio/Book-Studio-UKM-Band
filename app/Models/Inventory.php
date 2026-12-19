<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $fillable = [
        'equipment_code',
        'equipment_name',
        'quantity',
        'status',
        'notes',
    ];

    public function bookings()
    {
        return $this->belongsToMany(Booking::class, 'booking_equipment');
    }
}
