@extends('layouts.rainforest')

@section('title', 'Waiting For Payment')
@section('hero_mark', 'M-Pesa Verification')
@section('hero_title', 'Processing Your Payment')
@section('hero_text', 'Confirm the STK prompt on your phone. Your ticket is issued automatically once payment clears.')

@section('content')
    <div class="wait-wrap">
        <div class="spinner" aria-hidden="true"></div>
        <p>Please complete the M-Pesa payment prompt on your handset.</p>
        <p>Enter your PIN when prompted to confirm the charge.</p>
        <div class="status-pill" id="status">Waiting for payment confirmation...</div>

        <div class="actions" style="justify-content:center; margin-top: 16px;">
            <a href="{{ request()->getBaseUrl() ?: '/' }}" class="btn btn-ghost">Start A New Purchase</a>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const checkoutRequestId = @json($checkoutRequestId);
        const appBase = @json(rtrim(request()->getBaseUrl(), '/'));
        const redirectTicketUrlTemplate = appBase + @json(route('ticket.show', ['id' => '__TICKET_ID__'], false));
        const checkPaymentUrlTemplate = appBase + @json(route('payment.check', ['checkoutId' => '__CHECKOUT_ID__'], false));
        const statusEl = $('#status');
        const pendingPollIntervalMs = 8000;
        const errorPollIntervalMs = 12000;

        function setStatus(text, state) {
            statusEl.removeClass('is-error is-warning');
            if (state) {
                statusEl.addClass(state);
            }
            statusEl.text(text);
        }

        function checkPayment() {
            if (!checkoutRequestId) {
                setStatus('No checkout ID found. Please restart the purchase process.', 'is-error');
                return;
            }

            $.ajax({
                url: checkPaymentUrlTemplate.replace('__CHECKOUT_ID__', encodeURIComponent(checkoutRequestId)),
                type: 'GET',
                success: function(response) {
                    if (response.status === 'paid' && response.ticket_id) {
                        setStatus('Payment confirmed. Redirecting to your ticket...');
                        window.location.href = redirectTicketUrlTemplate.replace('__TICKET_ID__', response.ticket_id);
                    } else if (response.status === 'failed') {
                        setStatus('Payment failed or was cancelled. Please try again.', 'is-warning');
                    } else if (response.status === 'not_found') {
                        setStatus('Payment session not found. Please restart purchase.', 'is-error');
                    } else {
                        setStatus('Waiting for payment... ' + new Date().toLocaleTimeString());
                        setTimeout(checkPayment, pendingPollIntervalMs);
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 404) {
                        setStatus('Payment session not found. Please restart purchase.', 'is-error');
                        return;
                    }

                    setStatus('Connection issue while checking payment. Retrying...', 'is-warning');
                    setTimeout(checkPayment, errorPollIntervalMs);
                }
            });
        }

        $(document).ready(function() {
            setTimeout(checkPayment, 1800);
        });
    </script>
@endsection
