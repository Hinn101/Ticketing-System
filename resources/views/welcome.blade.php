@extends('layouts.rainforest')

@section('title', 'Ticketing')
@section('hero_mark', 'TICKET')
@section('hero_title', 'Book Your Ticket In Seconds')
@section('hero_text', 'Fast M-Pesa checkout, instant QR issuance, and secure digital ticket delivery for single or corporate passes.')

@section('content')
    @php
        $configuredEventPrice = isset($eventPrice) && is_numeric($eventPrice) ? (float) $eventPrice : null;
        $isFixedEventPrice = $configuredEventPrice !== null && $configuredEventPrice > 0;
    @endphp

    <form id="ticketForm" class="ticket-form">
        <div class="form-grid">
            <label class="field">
                Attendee Name
                <input type="text" name="name" placeholder="e.g. Jane Mwangi" required>
            </label>

            <label class="field">
                Email Address
                <input type="email" name="email" placeholder="you@example.com" required>
            </label>

            <label class="field">
                Phone Number
                <input type="text" name="phone" placeholder="07XXXXXXXX" required>
            </label>

            <label class="field">
                Ticket Type
                <select name="ticket_type" required>
                    <option value="single">Single (1 validation)</option>
                    <option value="corporate">Corporate (8 validations)</option>
                </select>
            </label>

            <label class="field">
                Amount ({{ $currencyCode ?? 'KES' }})
                <input
                    type="number"
                    name="amount"
                    placeholder="1"
                    min="1"
                    step="0.01"
                    value="{{ $isFixedEventPrice ? number_format($configuredEventPrice, 2, '.', '') : '' }}"
                    {{ $isFixedEventPrice ? 'readonly' : 'required' }}
                >
                @if ($isFixedEventPrice)
                    <small style="font-size:12px;color:#4f6f62;">Set by admin settings.</small>
                @endif
            </label>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Buy Ticket</button>
            <span style="font-size: 13px; color: #3d6558; font-weight: 700;">M-Pesa STK prompt will appear on your phone.</span>
        </div>
    </form>

    <div class="notice" id="message" role="status" aria-live="polite">Enter your details to begin.</div>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(function() {
            const appBase = @json(rtrim(request()->getBaseUrl(), '/'));
            const buyTicketUrl = appBase + @json(route('buy.ticket', [], false));
            const ticketUrlTemplate = appBase + @json(route('ticket.show', ['id' => '__TICKET_ID__'], false));

            $('#ticketForm').submit(function(e) {
                e.preventDefault();

                $('#message')
                    .removeClass('is-error is-success')
                    .text('Sending STK push request. Check your phone.');

                $.ajax({
                    url: buyTicketUrl,
                    type: "POST",
                    data: $(this).serialize(),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#message')
                                .addClass('is-success')
                                .text(response.message || 'STK push sent. Redirecting...');

                            setTimeout(function() {
                                window.location.href = ticketUrlTemplate.replace('__TICKET_ID__', response.ticket_id);
                            }, 1100);
                        } else {
                            $('#message')
                                .addClass('is-error')
                                .text('Error: ' + (response.error || 'Unknown error'));
                        }
                    },
                    error: function(xhr) {
                        const err = xhr.responseJSON && xhr.responseJSON.error
                            ? xhr.responseJSON.error
                            : 'Error processing ticket purchase.';

                        $('#message')
                            .addClass('is-error')
                            .text(err);
                    }
                });
            });
        });
    </script>
@endsection
