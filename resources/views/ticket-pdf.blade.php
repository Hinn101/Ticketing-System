<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ticket PDF</title>
    <style>
        body {
            margin: 0;
            padding: 26px;
            font-family: DejaVu Sans, sans-serif;
            color: #113126;
            background: #f1f8f2;
        }

        .ticket-wrap {
            border: 1px solid #7bb88e;
            border-radius: 12px;
            overflow: hidden;
            background: #ffffff;
        }

        .ticket-head {
            background: #136749;
            color: #ffffff;
            padding: 16px 20px;
        }

        .ticket-head h1 {
            margin: 0;
            font-size: 22px;
            letter-spacing: 0.3px;
        }

        .ticket-head p {
            margin: 6px 0 0;
            font-size: 12px;
            opacity: 0.95;
        }

        .ticket-body {
            padding: 18px 20px;
        }

        .ticket-grid {
            width: 100%;
            border-collapse: collapse;
        }

        .ticket-grid td {
            vertical-align: top;
        }

        .details {
            width: 68%;
            padding-right: 14px;
        }

        .qr-side {
            width: 32%;
            text-align: center;
            border-left: 1px dashed #8fb9a2;
            padding-left: 14px;
        }

        .row {
            margin: 7px 0;
            font-size: 13px;
        }

        .row strong {
            color: #0a3b2b;
        }

        .ticket-code {
            margin-top: 12px;
            font-size: 13px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #edf7ef;
            border: 1px solid #cde6d2;
            display: inline-block;
        }

        .qr-caption {
            margin-top: 6px;
            font-size: 11px;
            color: #4f6c5d;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .foot {
            margin-top: 12px;
            font-size: 11px;
            color: #5f7568;
            border-top: 1px dashed #b9d7c4;
            padding-top: 9px;
        }
    </style>
</head>
<body>
    @php
        $validationLimit = $ticket->validationLimit();
        $validationsUsed = $ticket->validationsUsed();
        $remainingValidations = $ticket->remainingValidations();
        $qrCodeDataUri = null;
        try {
            $qrSvg = QrCode::format('svg')->size(220)->margin(1)->generate($ticket->ticket_code);
            $qrCodeDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);
        } catch (\Throwable $e) {
            $qrCodeDataUri = null;
        }
    @endphp

    <div class="ticket-wrap">
        <div class="ticket-head">
            <h1>Ticket</h1>
            <p>Payment confirmed. Present this pass at entrance.</p>
        </div>

        <div class="ticket-body">
            <table class="ticket-grid">
                <tr>
                    <td class="details">
                        <div class="row"><strong>Attendee:</strong> {{ $ticket->name }}</div>
                        <div class="row"><strong>Email:</strong> {{ $ticket->email }}</div>
                        <div class="row"><strong>Phone:</strong> {{ $ticket->phone }}</div>
                        <div class="row"><strong>Ticket Type:</strong> {{ ucfirst($ticket->ticket_type ?: 'single') }}</div>
                        <div class="row"><strong>Amount Paid:</strong> KES {{ number_format((float) $ticket->amount, 2) }}</div>
                        @if(!empty($ticket->mpesa_receipt))
                            <div class="row"><strong>M-Pesa Receipt:</strong> {{ $ticket->mpesa_receipt }}</div>
                        @endif
                        <div class="row"><strong>Validation Usage:</strong> {{ $validationsUsed }} / {{ $validationLimit }}</div>
                        <div class="row"><strong>Remaining Validations:</strong> {{ $remainingValidations }}</div>
                        <div class="ticket-code"><strong>Ticket Code:</strong> {{ $ticket->ticket_code }}</div>
                    </td>
                    <td class="qr-side">
                        @if ($qrCodeDataUri)
                            <img src="{{ $qrCodeDataUri }}" alt="Ticket QR Code" width="160" height="160">
                            <div class="qr-caption">Scan At Entrance</div>
                        @else
                            <div class="row"><strong>QR unavailable</strong></div>
                            <div class="row">Use ticket code above.</div>
                        @endif
                    </td>
                </tr>
            </table>

            <div class="foot">
                Keep this PDF for verification. Validation allowance for this ticket: {{ $validationLimit }}.
            </div>
        </div>
    </div>
</body>
</html>
