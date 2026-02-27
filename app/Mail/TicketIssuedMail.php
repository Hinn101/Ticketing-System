<?php

namespace App\Mail;

use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TicketIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var \App\Models\Ticket
     */
    public $ticket;

    /**
     * @var string|null
     */
    public $qrCodeDataUri;

    /**
     * @var string
     */
    public $ticketUrl;

    /**
     * @var string
     */
    public $downloadUrl;

    public function __construct(Ticket $ticket)
    {
        $this->ticket = $ticket;
        $this->qrCodeDataUri = $this->buildQrCodeDataUri($ticket->ticket_code);
        $this->ticketUrl = route('ticket.show', ['id' => $ticket->id]);
        $this->downloadUrl = route('ticket.download', ['id' => $ticket->id]);
    }

    public function build()
    {
        $mail = $this
            ->subject('Your Bus Ticket - '.$this->ticket->ticket_code)
            ->view('emails.ticket-pass');

        try {
            $pdf = Pdf::loadView('ticket-pdf', ['ticket' => $this->ticket]);
            $mail->attachData(
                $pdf->output(),
                'Ticket-'.$this->ticket->ticket_code.'.pdf',
                ['mime' => 'application/pdf']
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to attach ticket PDF to email.', [
                'ticket_id' => $this->ticket->id,
                'error' => $e->getMessage()
            ]);
        }

        return $mail;
    }

    private function buildQrCodeDataUri(string $ticketCode): ?string
    {
        try {
            $svg = QrCode::format('svg')->size(220)->margin(1)->generate($ticketCode);

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
