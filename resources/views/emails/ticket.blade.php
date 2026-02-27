<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Ticket</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f0f0f0;
            display: flex;
            justify-content: center;
            padding: 50px;
        }

        .ticket {
            background-color: #fff;
            width: 600px;
            border: 2px dashed #e74c3c;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .ticket-header {
            background-color: #e74c3c;
            color: #fff;
            text-align: center;
            padding: 20px;
        }

        .ticket-header h1 {
            margin: 0;
            font-size: 28px;
            letter-spacing: 1px;
        }

        .ticket-body {
            padding: 30px 20px;
            text-align: center;
        }

        .ticket-body p {
            margin: 10px 0;
            font-size: 16px;
        }

        .ticket-code {
            font-size: 20px;
            font-weight: bold;
            color: #e74c3c;
            margin: 15px 0;
        }

        .qr-code {
            margin-top: 25px;
        }

        /* Ticket stub styling */
        .ticket-footer {
            display: flex;
            justify-content: space-between;
            background-color: #f7f7f7;
            padding: 15px 20px;
            font-size: 14px;
            border-top: 2px dashed #e74c3c;
        }

        .ticket-footer div {
            flex: 1;
            text-align: center;
        }

        /* Optional: Print styles */
        @media print {
            body {
                background-color: #fff;
                padding: 0;
            }
            .ticket {
                box-shadow: none;
                border: 1px solid #000;
            }
        }
    </style>
</head>
<body>
    <div class="ticket">
        <!-- Header -->
        <div class="ticket-header">
            <h1>Your Event Ticket</h1>
        </div>

        <!-- Body -->
        <div class="ticket-body">
            <p>Hello <strong>{{ $ticket->name }}</strong>,</p>
            <p>Your ticket is confirmed! 🎟️</p>

            <p class="ticket-code">Ticket Code: {{ $ticket->ticket_code }}</p>

            <p>Scan this QR code at the entrance:</p>
            <div class="qr-code">
                <img src="data:image/png;base64,{{ base64_encode($qr) }}" alt="Ticket QR Code" width="200" height="200">
            </div>
        </div>

        <!-- Footer / Stub -->
        <div class="ticket-footer">
            <div>Event: {{ $ticket->event_name ?? 'Unknown Event' }}</div>
            <div>Date: {{ $ticket->event_date ?? 'TBA' }}</div>
            <div>Seat: {{ $ticket->seat ?? 'General' }}</div>
        </div>
    </div>
</body>
</html>
