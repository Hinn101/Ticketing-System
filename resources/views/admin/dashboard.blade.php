@extends('admin.layout')

@section('content')
    <div class="card" style="margin-bottom: 16px;">
        <div style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px;">
            <div style="background:#f7fbff;border:1px solid #d9e7f4;border-radius:12px;padding:12px;">
                <div style="font-size:12px;color:#5d7690;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;">Tickets Sold</div>
                <div style="font-size:30px;font-family:'Manrope',sans-serif;font-weight:800;">{{ number_format($stats['total_tickets']) }}</div>
                <div style="font-size:12px;color:#5d7690;">Today: {{ number_format($stats['today_tickets']) }}</div>
            </div>
            <div style="background:#f4fdf7;border:1px solid #cde9d6;border-radius:12px;padding:12px;">
                <div style="font-size:12px;color:#4e745c;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;">Paid Tickets</div>
                <div style="font-size:30px;font-family:'Manrope',sans-serif;font-weight:800;color:#1f7c3d;">{{ number_format($stats['paid_tickets']) }}</div>
                <div style="font-size:12px;color:#4e745c;">Unused paid: {{ number_format($stats['unused_paid_tickets']) }}</div>
            </div>
            <div style="background:#fff8e9;border:1px solid #f0ddae;border-radius:12px;padding:12px;">
                <div style="font-size:12px;color:#8d6a2f;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;">Pending Tickets</div>
                <div style="font-size:30px;font-family:'Manrope',sans-serif;font-weight:800;color:#9f650d;">{{ number_format($stats['pending_tickets']) }}</div>
                <div style="font-size:12px;color:#8d6a2f;">Awaiting payment</div>
            </div>
            <div style="background:#edf9f9;border:1px solid #cde7e8;border-radius:12px;padding:12px;">
                <div style="font-size:12px;color:#3d6f71;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;">Revenue ({{ $currency }})</div>
                <div style="font-size:30px;font-family:'Manrope',sans-serif;font-weight:800;color:#0d6f72;">{{ number_format($stats['total_revenue'], 2) }}</div>
                <div style="font-size:12px;color:#3d6f71;">Today: {{ number_format($stats['today_revenue'], 2) }}</div>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1.45fr 1fr;gap:14px;">
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:8px;">
                <h3 style="margin:0;font-family:'Manrope',sans-serif;font-size:18px;">Recent Tickets</h3>
                <a class="btn btn-secondary" href="{{ route('admin.tickets.index') }}">View All</a>
            </div>

            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Attendee</th>
                            <th>Ticket Code</th>
                            <th>Payment</th>
                            <th>Used</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTickets as $ticket)
                            <tr>
                                <td>#{{ $ticket->id }}</td>
                                <td>
                                    <div style="font-weight:700;">{{ $ticket->name }}</div>
                                    <div style="color:#638198;font-size:12px;">{{ $ticket->email }}</div>
                                </td>
                                <td><code>{{ $ticket->ticket_code }}</code></td>
                                <td>
                                    @if ($ticket->is_paid)
                                        <span class="badge success">Paid</span>
                                    @elseif ($ticket->payment_status === 'failed')
                                        <span class="badge error">Failed</span>
                                    @else
                                        <span class="badge warn">Pending</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($ticket->is_used)
                                        <span class="badge info">Used</span>
                                    @else
                                        <span class="badge success" style="background:#e7f5ea;color:#1f7c3d;">Not Used</span>
                                    @endif
                                </td>
                                <td>
                                    <a class="btn btn-secondary" href="{{ route('admin.tickets.show', $ticket) }}">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center;color:#6e8598;">No tickets available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 10px;font-family:'Manrope',sans-serif;font-size:18px;">Recent M-Pesa Transactions</h3>

            <div style="display:grid;gap:8px;">
                @forelse ($recentPayments as $payment)
                    <div style="border:1px solid #deebf4;background:#fbfdff;border-radius:10px;padding:10px 11px;">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
                            <div style="font-weight:700;">{{ optional($payment->ticket)->name ?? 'Unknown ticket' }}</div>
                            @if ($payment->status === 'completed')
                                <span class="badge success">Completed</span>
                            @elseif ($payment->status === 'failed')
                                <span class="badge error">Failed</span>
                            @else
                                <span class="badge warn">Pending</span>
                            @endif
                        </div>
                        <div style="margin-top:5px;font-size:12px;color:#607d92;">Ticket #{{ $payment->ticket_id }} | {{ $currency }} {{ number_format($payment->amount) }}</div>
                        <div style="margin-top:3px;font-size:12px;color:#607d92;">Receipt: {{ $payment->mpesa_receipt ?? '-' }}</div>
                        <div style="margin-top:3px;font-size:12px;color:#607d92;">Transaction ID: {{ $payment->checkout_request_id ?? '-' }}</div>
                    </div>
                @empty
                    <div style="color:#6e8598;font-size:14px;">No M-Pesa records yet.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        @media (max-width: 1120px) {
            #content-grid-fallback {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 960px) {
            .card > div[style*="grid-template-columns: repeat(4"] {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        @media (max-width: 640px) {
            .card > div[style*="grid-template-columns: repeat(4"] {
                grid-template-columns: 1fr !important;
            }

            div[style*="grid-template-columns:1.45fr 1fr"] {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
@endpush
