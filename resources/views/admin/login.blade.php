<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #18354b;
            --ink-soft: #5b7187;
            --brand: #0f7b88;
            --line: #cad9e6;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Public Sans", sans-serif;
            background:
                radial-gradient(110% 130% at 18% 12%, rgba(69, 153, 166, 0.44) 0%, rgba(69, 153, 166, 0) 45%),
                radial-gradient(70% 90% at 84% 18%, rgba(164, 214, 228, 0.58) 0%, rgba(164, 214, 228, 0) 46%),
                linear-gradient(150deg, #eaf3fb 0%, #dce8f2 100%);
            display: grid;
            place-items: center;
            padding: 20px;
            color: var(--ink);
        }

        .card {
            width: 100%;
            max-width: 430px;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: 0 20px 52px rgba(37, 68, 98, 0.16);
            padding: 26px;
        }

        h1 {
            margin: 0;
            font-family: "Manrope", sans-serif;
            font-size: 28px;
            font-weight: 800;
        }

        p {
            margin: 8px 0 18px;
            color: var(--ink-soft);
            font-size: 14px;
        }

        .field {
            margin-bottom: 12px;
        }

        .field label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
        }

        .field input {
            width: 100%;
            border: 1px solid #c4d3e2;
            border-radius: 10px;
            padding: 11px 12px;
            font-size: 14px;
            font-family: "Public Sans", sans-serif;
            color: #173449;
        }

        .field input:focus {
            outline: none;
            border-color: var(--brand);
            box-shadow: 0 0 0 4px rgba(15, 123, 136, 0.14);
        }

        button {
            width: 100%;
            border: 0;
            border-radius: 10px;
            padding: 11px 14px;
            background: linear-gradient(135deg, #0f7a86 0%, #1f95a0 100%);
            color: #f3fdff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .flash {
            margin-bottom: 12px;
            border-radius: 10px;
            padding: 10px 11px;
            font-size: 13px;
            font-weight: 600;
        }

        .flash.error {
            background: #fbeaea;
            color: #9f2f2f;
            border: 1px solid #edc7c7;
        }

        .flash.success {
            background: #e9f7ee;
            color: #1e7940;
            border: 1px solid #cae7d3;
        }
    </style>
</head>
<body>
    <form class="card" method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <h1>Admin Login</h1>
        <p>Sign in to manage tickets, validations, receipts, and system settings.</p>

        @if (session('status'))
            <div class="flash success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="flash error">{{ $errors->first() }}</div>
        @endif

        <div class="field">
            <label for="email">Admin Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
        </div>

        <button type="submit">Login</button>
    </form>
</body>
</html>
