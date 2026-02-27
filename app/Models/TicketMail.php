<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public $ticket;
    public $qr;

    public function __construct(Ticket $ticket, $qr)
    {
        $this->ticket = $ticket;
        $this->qr = $qr;
    }

    public function build()
    {
        return $this->subject('Your Event Ticket')
                    ->view('emails.ticket');
    }
}
