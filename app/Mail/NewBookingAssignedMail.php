<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewBookingAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking, public User $staff) {}

    public function build(): self
    {
        return $this->subject("Konfirmasi Booking Baru: {$this->booking->booking_code}")
            ->view('emails.new-booking-assigned');
    }
}
