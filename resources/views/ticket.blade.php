@extends('layouts.rainforest')

@section('title', 'Your Ticket')
@section('hero_mark', 'Ticket Issued')
@section('hero_title', 'Payment Successful')
@section('hero_text', 'Your Ticket pass is ready. Use this QR code or ticket code at verification.')

@section('content')
    @php
        $qrSvg = null;
        $validationLimit = $ticket->validationLimit();
        $validationsUsed = $ticket->validationsUsed();
        $remainingValidations = $ticket->remainingValidations();
        try {
            $qrSvg = QrCode::format('svg')->size(220)->margin(1)->generate($ticket->ticket_code);
        } catch (\Throwable $e) {
            $qrSvg = null;
        }
    @endphp

    <div class="ticket-card">
        <div class="ticket-summary">
            <h2 class="ticket-title">Ticket</h2>
            <ul class="meta-list">
                <li><span class="meta-label">Attendee:</span> {{ $ticket->name }}</li>
                <li><span class="meta-label">Email:</span> {{ $ticket->email }}</li>
                <li><span class="meta-label">Phone:</span> {{ $ticket->phone }}</li>
                <li><span class="meta-label">Ticket Type:</span> {{ ucfirst($ticket->ticket_type ?: 'single') }}</li>
                <li><span class="meta-label">Amount Paid:</span> KES {{ number_format((float) $ticket->amount, 2) }}</li>
                @if(!empty($ticket->mpesa_receipt))
                    <li><span class="meta-label">M-Pesa Receipt:</span> {{ $ticket->mpesa_receipt }}</li>
                @endif
                <li><span class="meta-label">Validation Usage:</span> {{ $validationsUsed }} / {{ $validationLimit }}</li>
                <li><span class="meta-label">Remaining Validations:</span> {{ $remainingValidations }}</li>
                <li><span class="meta-label">Status:</span> Confirmed</li>
            </ul>
            <span class="ticket-code">{{ $ticket->ticket_code }}</span>
        </div>

        <div class="qr-frame">
            @if ($qrSvg)
                {!! $qrSvg !!}
                <div class="qr-note">Scan At Entrance</div>
            @else
                <p style="margin: 0; color: #7b2a2a; font-weight: 700;">QR currently unavailable.</p>
                <p style="margin: 8px 0 0;">Use ticket code: <strong>{{ $ticket->ticket_code }}</strong></p>
            @endif
        </div>
    </div>

    <div class="actions" style="margin-top: 18px;">
        <a class="btn btn-primary" href="{{ rtrim(request()->getBaseUrl(), '/') . route('ticket.download', $ticket->id, false) }}">Download Ticket PDF</a>
        <a class="btn btn-ghost" href="{{ request()->getBaseUrl() ?: '/' }}">Book Another Ticket</a>
    </div>
@endsection
