@php
    $portalName = !empty($branding['company_name']) ? $branding['company_name'] : branding_name();
    $portalFavicon = !empty($branding['favicon_url']) ? $branding['favicon_url'] : asset('favicon.ico');
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>419 - Session Expired | {{ $portalName }}</title>
    <link rel="shortcut icon" href="{{ $portalFavicon }}" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --orb-primary: {{ $branding['primary_color'] ?? '#6D28D9' }};
            --orb-primary-deep: #4C1D95;
            --orb-primary-bright: #7C3AED;
            --orb-primary-soft: #EDE9FE;
            --orb-text: #111827;
            --orb-muted: #4B5563;
            --orb-border: #D8CCF8;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--orb-text);
            background: #F4F1FF;
            overflow-x: hidden;
        }

        .scene {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 28px 20px 26px;
            background:
                radial-gradient(ellipse 85% 48% at 50% 0%, #5B21B6 0%, #7C3AED 36%, rgba(167, 139, 250, 0.42) 64%, rgba(244, 241, 255, 0) 86%),
                linear-gradient(165deg, #EAE3FF 0%, #F7F5FF 48%, #EEE8FF 100%);
            overflow: hidden;
        }

        /* Decorative corner waves */
        .wave-top-left,
        .wave-bottom-right {
            position: absolute;
            pointer-events: none;
            z-index: 0;
        }

        .wave-top-left {
            top: 0;
            left: 0;
            width: clamp(240px, 34vw, 520px);
            height: auto;
        }

        .wave-bottom-right {
            bottom: 0;
            right: 0;
            width: clamp(280px, 40vw, 620px);
            height: auto;
        }

        .brand-header {
            position: relative;
            z-index: 2;
            text-align: center;
            margin-top: 4px;
        }

        .brand-row {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .brand-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .brand-logo-img {
            display: block;
            max-height: 46px;
            max-width: 220px;
            width: auto;
            height: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 12px rgba(30, 10, 80, 0.18));
        }

        .brand-name {
            font-size: clamp(20px, 2.4vw, 25px);
            font-weight: 800;
            color: #FFFFFF;
            letter-spacing: -0.02em;
            text-shadow: 0 2px 10px rgba(38, 12, 95, 0.25);
        }

        .brand-tagline {
            margin-top: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 0.22em;
            color: rgba(255, 255, 255, 0.88);
            text-transform: uppercase;
        }

        .brand-tagline::before,
        .brand-tagline::after {
            content: "";
            width: 36px;
            height: 1px;
            background: rgba(255, 255, 255, 0.45);
        }

        .main-content {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 560px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin: auto 0;
        }

        .illustration-wrap {
            width: 100%;
            max-width: 340px;
            margin-bottom: 10px;
        }

        .illustration-wrap svg {
            width: 100%;
            height: auto;
            display: block;
            filter: drop-shadow(0 18px 28px rgba(91, 33, 182, 0.16));
        }

        .badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border-radius: 999px;
            background: rgba(124, 58, 237, 0.13);
            color: #5B21B6;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 14px;
            border: 1px solid rgba(124, 58, 237, 0.16);
        }

        .title-row {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-bottom: 12px;
        }

        .rays {
            width: 24px;
            height: 24px;
            flex-shrink: 0;
            color: #7C3AED;
            opacity: 0.75;
        }

        h1 {
            margin: 0;
            font-size: clamp(30px, 4.4vw, 42px);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.025em;
            color: #111827;
        }

        h1 .accent {
            background: linear-gradient(135deg, #6D28D9 0%, #8B5CF6 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .description {
            margin: 0 auto 28px;
            max-width: 470px;
            font-size: 15px;
            line-height: 1.65;
            color: var(--orb-muted);
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 14px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-width: 162px;
            padding: 13px 26px;
            border-radius: 999px;
            font-size: 14.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn svg {
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .btn-primary {
            background: linear-gradient(135deg, #5B21B6 0%, #7C3AED 55%, #9333EA 100%);
            color: #FFFFFF;
            box-shadow: 0 10px 24px rgba(109, 40, 217, 0.34);
        }

        .btn-primary:hover {
            box-shadow: 0 14px 28px rgba(109, 40, 217, 0.42);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(8px);
            color: #1F2937;
            border-color: var(--orb-border);
            box-shadow: 0 6px 16px rgba(17, 24, 39, 0.05);
        }

        .btn-secondary:hover {
            background: #FFFFFF;
            border-color: #B79FF5;
        }

        .page-footer {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 440px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            font-size: 12.5px;
            font-weight: 500;
            color: #6B7280;
        }

        .page-footer::before,
        .page-footer::after {
            content: "";
            flex: 1;
            height: 1px;
            background: rgba(124, 58, 237, 0.22);
        }

        @media (max-width: 520px) {
            .brand-tagline {
                font-size: 9px;
                letter-spacing: 0.15em;
            }
            .brand-tagline::before,
            .brand-tagline::after {
                width: 20px;
            }
            .rays {
                display: none;
            }
            .btn {
                width: 100%;
                max-width: 260px;
            }
        }
    </style>
</head>
<body>
    <main class="scene">
        <!-- Top-left decorative wave -->
        <svg class="wave-top-left" viewBox="0 0 500 320" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="waveTL1" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#4C1D95" stop-opacity="0.85"/>
                    <stop offset="100%" stop-color="#8B5CF6" stop-opacity="0.15"/>
                </linearGradient>
                <linearGradient id="waveTL2" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#6D28D9" stop-opacity="0.55"/>
                    <stop offset="100%" stop-color="#C4B5FD" stop-opacity="0.05"/>
                </linearGradient>
            </defs>
            <path d="M0 0H420C320 95 190 130 0 250V0Z" fill="url(#waveTL1)"/>
            <path d="M0 0H310C220 110 120 185 0 300V0Z" fill="url(#waveTL2)"/>
            <path d="M0 215C135 160 255 95 365 0" stroke="rgba(255,255,255,0.28)" stroke-width="1.2"/>
            <path d="M0 245C155 180 285 110 400 0" stroke="rgba(255,255,255,0.18)" stroke-width="1"/>
        </svg>

        <!-- Bottom-right decorative wave -->
        <svg class="wave-bottom-right" viewBox="0 0 560 320" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="waveBR1" x1="0" y1="1" x2="1" y2="0">
                    <stop offset="0%" stop-color="#C4B5FD" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="#7C3AED" stop-opacity="0.82"/>
                </linearGradient>
                <linearGradient id="waveBR2" x1="0" y1="1" x2="1" y2="0">
                    <stop offset="0%" stop-color="#DDD6FE" stop-opacity="0.18"/>
                    <stop offset="100%" stop-color="#5B21B6" stop-opacity="0.72"/>
                </linearGradient>
            </defs>
            <path d="M560 320H70C215 245 360 175 560 60V320Z" fill="url(#waveBR1)"/>
            <path d="M560 320H210C330 255 445 200 560 125V320Z" fill="url(#waveBR2)"/>
            <path d="M160 320C310 245 435 170 560 90" stroke="rgba(255,255,255,0.34)" stroke-width="1.2"/>
            <path d="M225 320C360 255 470 190 560 125" stroke="rgba(255,255,255,0.22)" stroke-width="1"/>
        </svg>

        <!-- Center Content -->
        <section class="main-content" aria-labelledby="error-title">
            <div class="illustration-wrap" aria-hidden="true">
                <svg viewBox="0 0 360 245" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="cardBg" x1="150" y1="28" x2="292" y2="188" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FFFFFF"/>
                            <stop offset="100%" stop-color="#EDE9FE"/>
                        </linearGradient>
                        <linearGradient id="cardHeader" x1="150" y1="28" x2="292" y2="54" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#5B21B6"/>
                            <stop offset="100%" stop-color="#7C3AED"/>
                        </linearGradient>
                        <linearGradient id="glassBody" x1="115" y1="68" x2="178" y2="180" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.92"/>
                            <stop offset="50%" stop-color="#DDD6FE" stop-opacity="0.55"/>
                            <stop offset="100%" stop-color="#C4B5FD" stop-opacity="0.78"/>
                        </linearGradient>
                        <linearGradient id="capGrad" x1="96" y1="54" x2="196" y2="74" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#8B5CF6"/>
                            <stop offset="50%" stop-color="#6D28D9"/>
                            <stop offset="100%" stop-color="#4C1D95"/>
                        </linearGradient>
                        <linearGradient id="sandGrad" x1="146" y1="95" x2="146" y2="182" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#A78BFA"/>
                            <stop offset="100%" stop-color="#5B21B6"/>
                        </linearGradient>
                        <linearGradient id="lockGrad" x1="236" y1="126" x2="278" y2="194" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#8B5CF6"/>
                            <stop offset="100%" stop-color="#4C1D95"/>
                        </linearGradient>
                        <linearGradient id="leafGrad" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#C4B5FD" stop-opacity="0.9"/>
                            <stop offset="100%" stop-color="#7C3AED" stop-opacity="0.45"/>
                        </linearGradient>
                        <radialGradient id="floorShadow" cx="50%" cy="50%" r="50%">
                            <stop offset="0%" stop-color="#5B21B6" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="#5B21B6" stop-opacity="0"/>
                        </radialGradient>
                    </defs>

                    <!-- Soft floor shadow -->
                    <ellipse cx="184" cy="206" rx="126" ry="18" fill="url(#floorShadow)"/>

                    <!-- Left leaves -->
                    <path d="M98 182C76 164 62 142 62 118C84 128 98 150 102 182Z" fill="url(#leafGrad)"/>
                    <path d="M106 184C92 162 88 134 96 108C110 128 114 156 108 184Z" fill="url(#leafGrad)" opacity="0.8"/>

                    <!-- Right leaves -->
                    <path d="M268 184C286 166 298 144 298 122C278 132 266 152 264 184Z" fill="url(#leafGrad)"/>
                    <path d="M260 184C272 162 276 138 268 116C256 134 252 158 258 184Z" fill="url(#leafGrad)" opacity="0.75"/>

                    <!-- Login / Session Window Card -->
                    <g transform="rotate(4 220 110)">
                        <rect x="150" y="34" width="138" height="152" rx="16" fill="url(#cardBg)" stroke="#DDD6FE" stroke-width="1.5"/>
                        <path d="M150 50C150 41.1634 157.163 34 166 34H272C280.837 34 288 41.1634 288 50V58H150V50Z" fill="url(#cardHeader)"/>
                        <circle cx="166" cy="46" r="2.8" fill="#FFFFFF" opacity="0.85"/>
                        <circle cx="176" cy="46" r="2.8" fill="#FFFFFF" opacity="0.65"/>
                        <circle cx="186" cy="46" r="2.8" fill="#FFFFFF" opacity="0.45"/>

                        <!-- Avatar circle -->
                        <circle cx="219" cy="88" r="21" fill="#DDD6FE"/>
                        <circle cx="219" cy="82" r="7" fill="#FFFFFF"/>
                        <path d="M206 101C208.5 94.5 213.5 92 219 92C224.5 92 229.5 94.5 232 101" fill="#FFFFFF"/>

                        <!-- Input & password dots -->
                        <rect x="174" y="120" width="90" height="16" rx="8" fill="#FFFFFF" stroke="#DDD6FE" stroke-width="1"/>
                        <circle cx="204" cy="128" r="2.3" fill="#7C3AED"/>
                        <circle cx="214" cy="128" r="2.3" fill="#7C3AED"/>
                        <circle cx="224" cy="128" r="2.3" fill="#7C3AED"/>
                        <circle cx="234" cy="128" r="2.3" fill="#7C3AED"/>

                        <rect x="186" y="146" width="66" height="8" rx="4" fill="#C4B5FD" opacity="0.7"/>
                        <rect x="196" y="160" width="46" height="7" rx="3.5" fill="#DDD6FE"/>
                    </g>

                    <!-- Hourglass -->
                    <!-- Glass bulbs -->
                    <path d="M112 68H180C180 96 164 113 152 124C164 135 180 152 180 182H112C112 152 128 135 140 124C128 113 112 96 112 68Z"
                          fill="url(#glassBody)" stroke="#FFFFFF" stroke-width="2"/>

                    <!-- Top sand -->
                    <path d="M126 96C134 106 142 114 146 119C150 114 158 106 166 96C155 93 137 93 126 96Z" fill="url(#sandGrad)" opacity="0.9"/>
                    <!-- Falling sand stream -->
                    <line x1="146" y1="120" x2="146" y2="162" stroke="#7C3AED" stroke-width="2.2" stroke-linecap="round" stroke-dasharray="3 3"/>
                    <!-- Bottom sand mound -->
                    <path d="M118 180C122 162 135 152 146 152C157 152 170 162 174 180H118Z" fill="url(#sandGrad)"/>

                    <!-- Glass highlight -->
                    <path d="M121 76C122 92 130 105 138 114" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" opacity="0.7"/>
                    <path d="M122 170C124 157 130 147 137 139" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" opacity="0.65"/>

                    <!-- Top cap -->
                    <ellipse cx="146" cy="64" rx="46" ry="10" fill="url(#capGrad)"/>
                    <ellipse cx="146" cy="60" rx="46" ry="9" fill="#8B5CF6"/>
                    <ellipse cx="146" cy="59" rx="34" ry="5" fill="#A78BFA" opacity="0.45"/>

                    <!-- Bottom base -->
                    <ellipse cx="146" cy="187" rx="46" ry="10" fill="#4C1D95"/>
                    <ellipse cx="146" cy="183" rx="46" ry="9" fill="url(#capGrad)"/>

                    <!-- Padlock -->
                    <path d="M244 134V123C244 114.716 250.716 108 259 108C267.284 108 274 114.716 274 123V134"
                          stroke="#6D28D9" stroke-width="6.5" stroke-linecap="round"/>
                    <rect x="234" y="132" width="50" height="44" rx="11" fill="url(#lockGrad)"/>
                    <rect x="236" y="134" width="46" height="40" rx="9" stroke="rgba(255,255,255,0.22)" stroke-width="1"/>
                    <circle cx="259" cy="151" r="4.5" fill="#FFFFFF"/>
                    <path d="M256.8 154H261.2L262.4 164H255.6L256.8 154Z" fill="#FFFFFF"/>

                    <!-- Sparkles -->
                    <path d="M98 98L100 103L105 105L100 107L98 112L96 107L91 105L96 103L98 98Z" fill="#A78BFA" opacity="0.8"/>
                    <path d="M300 92L301.5 96L305.5 97.5L301.5 99L300 103L298.5 99L294.5 97.5L298.5 96L300 92Z" fill="#A78BFA" opacity="0.75"/>
                </svg>
            </div>

            <div class="badge-pill">Error 419 &bull; Session Expired</div>

            <div class="title-row">
                <svg class="rays" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M18 7L9 4M17 12L6 12M18 17L9 20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <h1 id="error-title">Session <span class="accent">Expired</span></h1>
                <svg class="rays" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M6 7L15 4M7 12L18 12M6 17L15 20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>

            <p class="description">
                Your session timed out due to inactivity or a missing security token.
                Please refresh the previous page or sign in again to continue.
            </p>

            <div class="actions">
                <a href="{{ route('login') }}" class="btn btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                        <polyline points="10 17 15 12 10 7"/>
                        <line x1="15" y1="12" x2="3" y2="12"/>
                    </svg>
                    Go to Login
                </a>
                <button type="button" class="btn btn-secondary" onclick="goBackOrRefresh()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"/>
                        <polyline points="12 19 5 12 12 5"/>
                    </svg>
                    Go Back
                </button>
            </div>
        </section>

        <footer class="page-footer">
            <span>{{ $portalName }}</span>
        </footer>
    </main>

    <script>
        function goBackOrRefresh() {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = @json(route('login'));
            }
        }
    </script>
</body>
</html>
