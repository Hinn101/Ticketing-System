<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ticketing System')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Sora:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --forest-deep: #06271f;
            --forest-mid: #0f4f3c;
            --forest-bright: #1d825f;
            --moss: #8ccf8d;
            --fern: #b7e38f;
            --sunwash: #f5f5b8;
            --card: rgba(246, 255, 248, 0.9);
            --card-border: rgba(178, 220, 171, 0.6);
            --text-main: #103127;
            --text-soft: #365a4d;
            --shadow: 0 24px 50px rgba(7, 38, 29, 0.35);
            --success: #17653f;
            --warning: #9a6a12;
            --danger: #a32727;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;
        }

        body {
            font-family: "Nunito Sans", sans-serif;
            color: var(--text-main);
            background:
                radial-gradient(120% 130% at 12% 2%, rgba(140, 207, 141, 0.35) 0%, rgba(140, 207, 141, 0) 48%),
                radial-gradient(95% 120% at 92% 8%, rgba(29, 130, 95, 0.5) 0%, rgba(29, 130, 95, 0) 56%),
                linear-gradient(140deg, #042019 0%, #0a3f31 42%, #0d3228 100%);
            position: relative;
            overflow-x: hidden;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            pointer-events: none;
            z-index: 0;
            opacity: 0.8;
        }

        body::before {
            width: 44vw;
            height: 44vw;
            min-width: 320px;
            min-height: 320px;
            left: -12vw;
            top: 48vh;
            background:
                radial-gradient(circle at 36% 40%, rgba(183, 227, 143, 0.4) 0%, rgba(183, 227, 143, 0) 58%),
                radial-gradient(circle at 68% 64%, rgba(62, 149, 98, 0.28) 0%, rgba(62, 149, 98, 0) 62%);
            filter: blur(4px);
            animation: driftLeft 16s ease-in-out infinite;
        }

        body::after {
            width: 36vw;
            height: 36vw;
            min-width: 280px;
            min-height: 280px;
            right: -10vw;
            top: 8vh;
            background:
                radial-gradient(circle at 28% 30%, rgba(245, 245, 184, 0.22) 0%, rgba(245, 245, 184, 0) 52%),
                radial-gradient(circle at 58% 66%, rgba(29, 130, 95, 0.35) 0%, rgba(29, 130, 95, 0) 62%);
            filter: blur(3px);
            animation: driftRight 14s ease-in-out infinite;
        }

        .page-shell {
            position: relative;
            z-index: 1;
            max-width: 960px;
            margin: 0 auto;
            padding: 52px 20px 70px;
            animation: reveal 0.65s ease-out both;
        }

        .hero {
            color: #eaf6ec;
            margin-bottom: 18px;
        }

        .hero-mark {
            display: inline-block;
            margin-bottom: 12px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #def2d8;
            border: 1px solid rgba(222, 242, 216, 0.5);
            border-radius: 999px;
            padding: 6px 10px;
            background: rgba(14, 70, 52, 0.45);
            backdrop-filter: blur(6px);
        }

        .hero h1 {
            margin: 0;
            font-family: "Sora", sans-serif;
            font-size: clamp(28px, 4.8vw, 44px);
            line-height: 1.08;
            letter-spacing: 0.01em;
            text-shadow: 0 6px 24px rgba(3, 26, 20, 0.35);
        }

        .hero p {
            margin: 12px 0 0;
            max-width: 680px;
            font-size: clamp(16px, 2vw, 19px);
            color: #d9efde;
        }

        .panel {
            background: var(--card);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(8px);
            padding: clamp(18px, 3vw, 34px);
        }

        .ticket-form {
            display: grid;
            gap: 16px;
            margin-top: 6px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-soft);
            letter-spacing: 0.02em;
        }

        .field.full {
            grid-column: 1 / -1;
        }

        .field input,
        .field select {
            width: 100%;
            border: 1px solid #b8d7bf;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.92);
            color: #143529;
            padding: 12px 14px;
            font-size: 15px;
            font-family: "Nunito Sans", sans-serif;
            transition: border-color 0.22s ease, box-shadow 0.22s ease, transform 0.22s ease;
        }

        .field input:focus,
        .field select:focus {
            outline: none;
            border-color: #2e8f68;
            box-shadow: 0 0 0 4px rgba(46, 143, 104, 0.14);
            transform: translateY(-1px);
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-top: 4px;
        }

        .btn {
            appearance: none;
            border: 0;
            border-radius: 12px;
            padding: 11px 18px;
            font-family: "Sora", sans-serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.02em;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            filter: saturate(1.04);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-primary {
            color: #effff5;
            background: linear-gradient(135deg, #166e53 0%, #22966d 100%);
            box-shadow: 0 10px 22px rgba(20, 99, 72, 0.28);
        }

        .btn-ghost {
            color: #113328;
            background: rgba(218, 241, 220, 0.88);
            border: 1px solid rgba(127, 172, 136, 0.64);
        }

        .notice {
            margin-top: 12px;
            border-radius: 12px;
            padding: 11px 13px;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.01em;
            background: rgba(195, 228, 197, 0.5);
            color: #2f6048;
        }

        .notice.is-success {
            background: rgba(128, 198, 145, 0.35);
            color: var(--success);
        }

        .notice.is-error {
            background: rgba(255, 210, 210, 0.46);
            color: var(--danger);
        }

        .wait-wrap {
            text-align: center;
        }

        .spinner {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            border: 4px solid rgba(31, 123, 89, 0.25);
            border-top-color: #1a8f66;
            margin: 8px auto 16px;
            animation: spin 0.95s linear infinite;
        }

        .wait-wrap p {
            margin: 6px 0;
            color: #29513f;
            font-size: 15px;
        }

        .status-pill {
            margin: 14px auto 0;
            display: inline-block;
            border-radius: 999px;
            border: 1px solid rgba(85, 142, 96, 0.45);
            padding: 8px 16px;
            background: rgba(215, 240, 215, 0.78);
            font-weight: 700;
            color: #1d5e40;
        }

        .status-pill.is-error {
            color: var(--danger);
            background: rgba(255, 212, 212, 0.7);
            border-color: rgba(185, 66, 66, 0.45);
        }

        .status-pill.is-warning {
            color: var(--warning);
            background: rgba(255, 236, 189, 0.75);
            border-color: rgba(201, 146, 35, 0.45);
        }

        .ticket-card {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 18px;
        }

        .ticket-summary {
            border: 1px dashed #7cb194;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.72);
            padding: 16px;
        }

        .ticket-title {
            margin: 0 0 8px;
            font-family: "Sora", sans-serif;
            font-size: 24px;
            color: #0f4f3c;
        }

        .meta-list {
            margin: 0;
            padding: 0;
            list-style: none;
            display: grid;
            gap: 9px;
        }

        .meta-list li {
            font-size: 15px;
            color: #234739;
        }

        .meta-label {
            font-weight: 800;
            color: #0c3428;
        }

        .ticket-code {
            margin-top: 16px;
            display: inline-block;
            border-radius: 10px;
            background: #103f30;
            color: #eefcf2;
            padding: 8px 12px;
            font-family: "Sora", sans-serif;
            font-size: 13px;
            letter-spacing: 0.08em;
        }

        .qr-frame {
            border-radius: 16px;
            border: 1px solid #b3d8bc;
            background: rgba(255, 255, 255, 0.84);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px;
            text-align: center;
        }

        .qr-frame svg {
            max-width: 100%;
            height: auto;
        }

        .qr-note {
            font-size: 12px;
            font-weight: 700;
            color: #527265;
            margin-top: 10px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        @media (max-width: 860px) {
            .ticket-card {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .page-shell {
                padding-top: 30px;
                padding-bottom: 40px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .panel {
                border-radius: 16px;
            }
        }

        @keyframes reveal {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @keyframes driftLeft {
            0%,
            100% {
                transform: translate3d(0, 0, 0);
            }
            50% {
                transform: translate3d(14px, -10px, 0);
            }
        }

        @keyframes driftRight {
            0%,
            100% {
                transform: translate3d(0, 0, 0);
            }
            50% {
                transform: translate3d(-12px, 12px, 0);
            }
        }
    </style>
    @stack('page_styles')
</head>
<body>
    <main class="page-shell">
        <header class="hero">
            <span class="hero-mark">@yield('hero_mark', 'HRMPEB')</span>
            <h1>@yield('hero_title', 'Smart Ticketing')</h1>
            @hasSection('hero_text')
                <p>@yield('hero_text')</p>
            @endif
        </header>

        <section class="panel">
            @yield('content')
        </section>
    </main>

    @yield('scripts')
</body>
</html>
