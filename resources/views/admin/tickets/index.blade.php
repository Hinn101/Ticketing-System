@extends('admin.layout')

@section('content')
    <div class="card" style="margin-bottom: 14px;">
        <form method="GET" action="{{ route('admin.tickets.index') }}">
            <div class="form-row">
                <div class="field">
                    <label for="search">Search</label>
                    <input id="search" type="text" name="search" value="{{ $filters['search'] }}" placeholder="Name, email, ticket code, receipt, transaction ID">
                </div>
                <div class="field">
                    <label for="status">Payment Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        <option value="paid" {{ $filters['status'] === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="failed" {{ $filters['status'] === 'failed' ? 'selected' : '' }}>Failed</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="used">Validation Status</label>
                    <select id="used" name="used">
                        <option value="">All</option>
                        <option value="1" {{ $filters['used'] === '1' ? 'selected' : '' }}>Limit Reached</option>
                        <option value="0" {{ $filters['used'] === '0' ? 'selected' : '' }}>Still Valid</option>
                    </select>
                </div>
                <div class="field">
                    <label for="ticket_type">Ticket Type</label>
                    <select id="ticket_type" name="ticket_type">
                        <option value="">All types</option>
                        <option value="single" {{ $filters['ticket_type'] === 'single' ? 'selected' : '' }}>Single</option>
                        <option value="corporate" {{ $filters['ticket_type'] === 'corporate' ? 'selected' : '' }}>Corporate</option>
                    </select>
                </div>
                <div class="field" style="display:flex;align-items:end;">
                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="{{ route('admin.tickets.index') }}" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;">
            <h3 style="margin:0;font-family:'Manrope',sans-serif;font-size:18px;">Ticket Register</h3>
            <div style="font-size:13px;color:#5f788d;">{{ number_format($tickets->total()) }} records</div>
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Attendee</th>
                        <th>Ticket</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>M-Pesa Receipt</th>
                        <th>Transaction ID</th>
                        <th>Payment</th>
                        <th>Validation</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        @php
                            $payment = $ticket->payment;
                            $receipt = $ticket->mpesa_receipt ?: optional($payment)->mpesa_receipt;
                            $txn = optional($payment)->checkout_request_id;
                        @endphp
                        <tr>
                            <td>#{{ $ticket->id }}</td>
                            <td>
                                <div style="font-weight:700;">{{ $ticket->name }}</div>
                                <div style="font-size:12px;color:#5b7690;">{{ $ticket->email }}</div>
                                <div style="font-size:12px;color:#5b7690;">{{ $ticket->phone }}</div>
                            </td>
                            <td><code>{{ $ticket->ticket_code }}</code></td>
                            <td>{{ ucfirst($ticket->ticket_type ?: 'single') }}</td>
                            <td>{{ $currency }} {{ number_format((float) $ticket->amount, 2) }}</td>
                            <td>{{ $receipt ?: '-' }}</td>
                            <td style="max-width: 230px; overflow-wrap:anywhere;">{{ $txn ?: '-' }}</td>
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
                                @php
                                    $validationUsed = $ticket->validationsUsed();
                                    $validationLimit = $ticket->validationLimit();
                                @endphp
                                @if ($ticket->is_used)
                                    <span class="badge info">Limit Reached</span>
                                @else
                                    <span class="badge success" style="background:#e7f5ea;color:#1f7c3d;">Still Valid</span>
                                @endif
                                <div style="font-size:12px;color:#5b7690;margin-top:4px;">{{ $validationUsed }} / {{ $validationLimit }}</div>
                            </td>
                            <td>{{ optional($ticket->created_at)->format('d M Y H:i') }}</td>
                            <td>
                                <a class="btn btn-secondary" href="{{ route('admin.tickets.show', $ticket) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" style="text-align:center;color:#68859a;">No tickets match your current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <div style="margin-top:14px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                <div style="font-size:13px;color:#60798d;">
                    Page {{ $tickets->currentPage() }} of {{ $tickets->lastPage() }}
                </div>
                <div style="display:flex;gap:8px;">
                    @if ($tickets->onFirstPage())
                        <span class="btn btn-secondary" style="opacity:0.55;pointer-events:none;">Previous</span>
                    @else
                        <a class="btn btn-secondary" href="{{ $tickets->previousPageUrl() }}">Previous</a>
                    @endif

                    @if ($tickets->hasMorePages())
                        <a class="btn btn-secondary" href="{{ $tickets->nextPageUrl() }}">Next</a>
                    @else
                        <span class="btn btn-secondary" style="opacity:0.55;pointer-events:none;">Next</span>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection
