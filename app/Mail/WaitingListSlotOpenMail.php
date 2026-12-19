<?php

namespace App\Mail;

use App\Models\WaitingList;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WaitingListSlotOpenMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public WaitingList $entry, public string $freedRange) {}

    public function build(): self
    {
        return $this->subject("Slot Studio Terbuka ({$this->entry->requested_date->format('d M Y')})")
            ->view('emails.waiting-list-open');
    }
}
