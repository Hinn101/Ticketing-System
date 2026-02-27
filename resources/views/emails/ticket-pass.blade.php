<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bus Ticket</title>
</head>
<body style="margin:0;padding:0;background:#f3f5f7;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    @php
        $validationLimit = $ticket->validationLimit();
        $validationsUsed = $ticket->validationsUsed();
        $remainingValidations = $ticket->remainingValidations();
    @endphp
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f3f5f7;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="680" cellpadding="0" cellspacing="0" border="0" style="max-width:680px;background:#ffffff;border:1px solid #d1d5db;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="background:#0f766e;padding:18px 24px;color:#ffffff;">
                            <div style="font-size:20px;font-weight:700;letter-spacing:0.3px;">TravelPass Ticket</div>
                            <div style="font-size:13px;opacity:0.92;margin-top:4px;">Payment confirmed and ticket issued</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="top" style="padding-right:16px;">
                                        <div style="font-size:16px;font-weight:700;margin-bottom:12px;">Attendee</div>
                                        <div style="font-size:14px;line-height:1.7;">
                                            <div><strong>Name:</strong> {{ $ticket->name }}</div>
                                            <div><strong>Email:</strong> {{ $ticket->email }}</div>
                                            <div><strong>Phone:</strong> {{ $ticket->phone }}</div>
                                            <div><strong>Ticket Type:</strong> {{ ucfirst($ticket->ticket_type ?: 'single') }}</div>
                                            <div><strong>Amount:</strong> KES {{ number_format((float) $ticket->amount, 2) }}</div>
                                            <div><strong>Validation Usage:</strong> {{ $validationsUsed }} / {{ $validationLimit }}</div>
                                            <div><strong>Remaining Validations:</strong> {{ $remainingValidations }}</div>
                                            <div><strong>Issued:</strong> {{ $ticket->updated_at ? $ticket->updated_at->format('d M Y H:i') : now()->format('d M Y H:i') }}</div>
                                        </div>
                                    </td>
                                    <td width="200" align="center" valign="top" style="border-left:1px dashed #9ca3af;padding-left:16px;">
                                        <div style="font-size:12px;color:#6b7280;margin-bottom:8px;">SCAN AT BOARDING</div>
                                        @if ($qrCodeDataUri)
                                            <img src="{{ $qrCodeDataUri }}" alt="Ticket QR" width="180" height="180" style="display:block;border:1px solid #e5e7eb;border-radius:6px;">
                                        @else
                                            <div style="font-size:12px;color:#6b7280;">QR unavailable</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 24px;">
                            <div style="height:1px;background:repeating-linear-gradient(to right,#9ca3af 0,#9ca3af 6px,transparent 6px,transparent 12px);"></div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 24px 24px;">
                            <div style="font-size:12px;color:#6b7280;">Ticket Code</div>
                            <div style="font-size:22px;font-weight:700;letter-spacing:1.2px;color:#111827;margin:4px 0 14px;">{{ $ticket->ticket_code }}</div>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td>
                                        <a href="{{ $ticketUrl }}" style="display:inline-block;padding:10px 14px;border-radius:6px;background:#0f766e;color:#ffffff;text-decoration:none;font-size:13px;">View Ticket</a>
                                    </td>
                                    <td width="10"></td>
                                    <td>
                                        <a href="{{ $downloadUrl }}" style="display:inline-block;padding:10px 14px;border-radius:6px;background:#1f2937;color:#ffffff;text-decoration:none;font-size:13px;">Download PDF</a>
                                    </td>
                                </tr>
                            </table>

                            <div style="margin-top:14px;font-size:12px;color:#6b7280;">
                                The ticket PDF is attached to this email. Keep this email and present the QR code or ticket code during verification.
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
