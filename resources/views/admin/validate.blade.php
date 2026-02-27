@extends('admin.layout')

@section('content')
    <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:14px;">
        <div class="card">
            <h3 style="margin:0 0 10px;font-family:'Manrope',sans-serif;font-size:20px;">Scan & Validate Ticket</h3>
            <p style="margin:0 0 14px;font-size:14px;color:#5f788d;">
                Use camera scan or paste a ticket code. Each successful validation increments usage until the ticket limit is reached.
            </p>

            <div class="form-row" style="grid-template-columns:2fr auto;align-items:end;">
                <div class="field" style="margin:0;">
                    <label for="ticket_code">Ticket Code</label>
                    <input id="ticket_code" type="text" placeholder="Scan QR or type ticket code">
                </div>
                <div>
                    <button id="validateBtn" type="button" class="btn btn-primary">Validate</button>
                </div>
            </div>

            <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
                <button id="startScanBtn" type="button" class="btn btn-secondary">Start Camera Scan</button>
                <button id="stopScanBtn" type="button" class="btn btn-secondary" style="display:none;">Stop Camera</button>
            </div>

            <div id="scannerWrap" style="display:none;margin-top:12px;border:1px solid #d7e5f0;border-radius:12px;overflow:hidden;">
                <div id="qr-reader" style="width:100%;"></div>
            </div>

            <div id="resultBox" class="flash warning" style="margin-top:14px;display:none;"></div>

            <div id="ticketDetailCard" style="display:none;margin-top:10px;border:1px solid #d8e5ef;border-radius:12px;background:#fbfdff;padding:12px;">
                <div style="font-weight:800;font-family:'Manrope',sans-serif;margin-bottom:8px;">Ticket Details</div>
                <div id="ticketDetailRows" style="display:grid;gap:5px;font-size:13px;color:#365065;"></div>
            </div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 10px;font-family:'Manrope',sans-serif;font-size:18px;">Recently Validated</h3>
            <div style="display:grid;gap:8px;">
                @forelse ($latestValidated as $ticket)
                    @php
                        $validationUsed = $ticket->validationsUsed();
                        $validationLimit = $ticket->validationLimit();
                    @endphp
                    <div style="border:1px solid #d8e4ee;background:#fbfdff;border-radius:10px;padding:9px 10px;">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
                            <strong>{{ $ticket->name }}</strong>
                            @if ($ticket->is_used)
                                <span class="badge info">Limit Reached</span>
                            @else
                                <span class="badge success">Validated</span>
                            @endif
                        </div>
                        <div style="font-size:12px;color:#5d7790;margin-top:3px;">{{ $ticket->ticket_code }}</div>
                        <div style="font-size:12px;color:#5d7790;margin-top:3px;">{{ $validationUsed }} / {{ $validationLimit }} used</div>
                        <div style="font-size:12px;color:#5d7790;margin-top:3px;">{{ optional($ticket->used_at)->format('d M Y H:i:s') ?: '-' }}</div>
                    </div>
                @empty
                    <div style="font-size:13px;color:#6d8598;">No validations recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        #qr-reader {
            border: 0 !important;
        }

        #qr-reader__dashboard_section_csr button {
            border-radius: 8px !important;
            border: 1px solid #c8d8e5 !important;
            background: #f2f8fc !important;
            color: #1c4662 !important;
            padding: 6px 10px !important;
            font-weight: 700 !important;
        }

        @media (max-width: 980px) {
            div[style*="grid-template-columns:1.2fr 1fr"] {
                grid-template-columns: 1fr !important;
            }

            div[style*="grid-template-columns:2fr auto"] {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
@endpush

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode" defer></script>
    <script>
        (function() {
            const currency = @json($currency);
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const validateUrl = @json(route('admin.validate.submit'));
            const input = document.getElementById('ticket_code');
            const validateBtn = document.getElementById('validateBtn');
            const startScanBtn = document.getElementById('startScanBtn');
            const stopScanBtn = document.getElementById('stopScanBtn');
            const scannerWrap = document.getElementById('scannerWrap');
            const resultBox = document.getElementById('resultBox');
            const ticketDetailCard = document.getElementById('ticketDetailCard');
            const ticketDetailRows = document.getElementById('ticketDetailRows');

            let scanner = null;
            let scannerActive = false;
            let scanLockUntil = 0;

            function setResult(message, kind) {
                resultBox.style.display = 'block';
                resultBox.className = 'flash';

                if (kind === 'valid') {
                    resultBox.classList.add('success');
                } else if (kind === 'used' || kind === 'unpaid') {
                    resultBox.classList.add('warning');
                } else {
                    resultBox.classList.add('error');
                }

                resultBox.textContent = message;
            }

            function showTicketDetails(ticket) {
                if (!ticket) {
                    ticketDetailCard.style.display = 'none';
                    ticketDetailRows.innerHTML = '';
                    return;
                }

                const rows = [
                    ['Ticket ID', '#' + ticket.id],
                    ['Attendee', ticket.name],
                    ['Email', ticket.email],
                    ['Phone', ticket.phone],
                    ['Ticket Code', ticket.ticket_code],
                    ['Ticket Type', ticket.ticket_type ? ticket.ticket_type.charAt(0).toUpperCase() + ticket.ticket_type.slice(1) : 'Single'],
                    ['Amount', currency + ' ' + Number(ticket.amount).toFixed(2)],
                    ['M-Pesa Receipt', ticket.mpesa_receipt || '-'],
                    ['Transaction ID', ticket.transaction_id || '-'],
                    ['Validation Usage', (ticket.validation_count || 0) + ' / ' + (ticket.max_validations || 1)],
                    ['Remaining Validations', ticket.remaining_validations || 0],
                    ['Used At', ticket.used_at || '-']
                ];

                ticketDetailRows.innerHTML = rows
                    .map(([label, value]) => '<div><strong>' + label + ':</strong> ' + value + '</div>')
                    .join('');
                ticketDetailCard.style.display = 'block';
            }

            function submitValidation(ticketCode) {
                const code = (ticketCode || '').trim();
                if (!code) {
                    setResult('Please provide a ticket code to validate.', 'error');
                    return;
                }

                fetch(validateUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ticket_code: code })
                })
                .then(async (response) => {
                    const data = await response.json();
                    return data;
                })
                .then((data) => {
                    setResult(data.message || 'Validation complete.', data.result || 'error');
                    showTicketDetails(data.ticket || null);
                })
                .catch(() => {
                    setResult('Unable to validate ticket right now. Please try again.', 'error');
                });
            }

            function onScanSuccess(decodedText) {
                const nowMs = Date.now();
                if (nowMs < scanLockUntil) {
                    return;
                }
                scanLockUntil = nowMs + 2500;
                input.value = decodedText;
                submitValidation(decodedText);
            }

            async function startScanner() {
                if (scannerActive) {
                    return;
                }

                if (typeof Html5Qrcode === 'undefined') {
                    setResult('QR scanner library failed to load. Refresh and retry.', 'error');
                    return;
                }

                scannerWrap.style.display = 'block';
                startScanBtn.style.display = 'none';
                stopScanBtn.style.display = 'inline-flex';

                scanner = new Html5Qrcode('qr-reader');
                try {
                    await scanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 240, height: 240 } },
                        onScanSuccess
                    );
                    scannerActive = true;
                } catch (error) {
                    setResult('Camera access failed. You can still paste ticket code manually.', 'warning');
                    scannerWrap.style.display = 'none';
                    startScanBtn.style.display = 'inline-flex';
                    stopScanBtn.style.display = 'none';
                }
            }

            async function stopScanner() {
                if (!scanner || !scannerActive) {
                    scannerWrap.style.display = 'none';
                    startScanBtn.style.display = 'inline-flex';
                    stopScanBtn.style.display = 'none';
                    return;
                }

                try {
                    await scanner.stop();
                    await scanner.clear();
                } catch (error) {
                    // No-op
                } finally {
                    scannerActive = false;
                    scannerWrap.style.display = 'none';
                    startScanBtn.style.display = 'inline-flex';
                    stopScanBtn.style.display = 'none';
                }
            }

            validateBtn.addEventListener('click', function() {
                submitValidation(input.value);
            });

            input.addEventListener('keydown', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    submitValidation(input.value);
                }
            });

            startScanBtn.addEventListener('click', startScanner);
            stopScanBtn.addEventListener('click', stopScanner);

            window.addEventListener('beforeunload', stopScanner);
        })();
    </script>
@endpush
