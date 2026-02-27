@extends('admin.layout')

@section('content')
    @php
        $payment = $ticket->payment;
        $validationUsed = $ticket->validationsUsed();
        $validationLimit = $ticket->validationLimit();
        $remainingValidations = $ticket->remainingValidations();
        $qrSvg = null;
        try {
            $qrSvg = QrCode::format('svg')->size(230)->margin(1)->generate($ticket->ticket_code);
        } catch (\Throwable $e) {
            $qrSvg = null;
        }
    @endphp

    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:14px;">
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;">
                <h3 style="margin:0;font-family:'Manrope',sans-serif;font-size:20px;">Ticket #{{ $ticket->id }}</h3>
                <a class="btn btn-secondary" href="{{ route('admin.tickets.index') }}">Back To Tickets</a>
            </div>

            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
                <div class="field">
                    <label>Attendee Name</label>
                    <input type="text" value="{{ $ticket->name }}" readonly>
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="text" value="{{ $ticket->email }}" readonly>
                </div>
                <div class="field">
                    <label>Phone</label>
                    <input type="text" value="{{ $ticket->phone }}" readonly>
                </div>
                <div class="field">
                    <label>Amount</label>
                    <input type="text" value="{{ $currency }} {{ number_format((float) $ticket->amount, 2) }}" readonly>
                </div>
                <div class="field">
                    <label>Ticket Type</label>
                    <input type="text" value="{{ ucfirst($ticket->ticket_type ?: 'single') }}" readonly>
                </div>
                <div class="field">
                    <label>Ticket Code</label>
                    <input type="text" value="{{ $ticket->ticket_code }}" readonly>
                </div>
                <div class="field">
                    <label>M-Pesa Receipt</label>
                    <input type="text" value="{{ $ticket->mpesa_receipt ?: optional($payment)->mpesa_receipt ?: '-' }}" readonly>
                </div>
                <div class="field">
                    <label>Transaction ID</label>
                    <input type="text" value="{{ optional($payment)->checkout_request_id ?: '-' }}" readonly>
                </div>
                <div class="field">
                    <label>Payment Status</label>
                    <input type="text" value="{{ $ticket->is_paid ? 'Paid' : ucfirst($ticket->payment_status) }}" readonly>
                </div>
                <div class="field">
                    <label>Validation Status</label>
                    <input type="text" value="{{ $ticket->is_used ? 'Limit Reached' : 'Still Valid' }}" readonly>
                </div>
                <div class="field">
                    <label>Validation Usage</label>
                    <input type="text" value="{{ $validationUsed }} / {{ $validationLimit }}" readonly>
                </div>
                <div class="field">
                    <label>Remaining Validations</label>
                    <input type="text" value="{{ $remainingValidations }}" readonly>
                </div>
                <div class="field">
                    <label>Used At</label>
                    <input type="text" value="{{ optional($ticket->used_at)->format('d M Y H:i:s') ?: '-' }}" readonly>
                </div>
                <div class="field">
                    <label>Created</label>
                    <input type="text" value="{{ optional($ticket->created_at)->format('d M Y H:i:s') }}" readonly>
                </div>
                <div class="field">
                    <label>Last Updated</label>
                    <input type="text" value="{{ optional($ticket->updated_at)->format('d M Y H:i:s') }}" readonly>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 10px;font-family:'Manrope',sans-serif;font-size:18px;">QR Verification</h3>
            <div style="border:1px solid #dbe7f0;border-radius:12px;background:#fcfeff;padding:12px;text-align:center;">
                @if ($qrSvg)
                    {!! $qrSvg !!}
                @else
                    <div style="color:#9a2f2f;font-weight:700;">QR code unavailable.</div>
                @endif
                <div style="margin-top:8px;font-size:12px;color:#627c92;text-transform:uppercase;letter-spacing:0.07em;">
                    Scan This Ticket At Boarding
                </div>
            </div>
            <div style="margin-top:12px;">
                <a class="btn btn-primary" href="{{ route('admin.validate') }}">Go To Validator</a>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        @media (max-width: 980px) {
            div[style*="grid-template-columns:1.4fr 1fr"] {
                grid-template-columns: 1fr !important;
            }

            div[style*="grid-template-columns:repeat(2,minmax(0,1fr))"] {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
@endpush
