<!DOCTYPE html>
<html lang="en" data-hmis-theme="blue">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ config('app.name', env('APP_NAME', 'AMC HMIS')) }} — Sign in</title>
    <script src="{{ vasset('assets/js/hmis-theme-switcher.js') }}"></script>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}" />
    <link rel="stylesheet" href="{{ vasset('assets/fonts/login/login-fonts.css') }}" />
    <link rel="stylesheet" href="{{ vasset('assets/css/hmis-theme.css') }}" />
    <link rel="stylesheet" href="{{ vasset('assets/css/login-page.css') }}" />
</head>
<body class="login-body">
    <div class="login-shell">
        <section class="login-visual" aria-label="Hospital care overview">
            <div class="login-visual-inner">
                @php
                    $loginLogo = file_exists(public_path('main_logo.jpg')) ? 'main_logo.jpg'
                        : (file_exists(public_path('logo.png')) ? 'logo.png'
                        : (file_exists(public_path('amc.jpeg')) ? 'amc.jpeg' : null));
                @endphp
                <div class="brand-block">
                    @if($loginLogo)
                        <div class="brand-logo-wrap">
                            <img
                                class="brand-logo"
                                src="{{ asset($loginLogo) }}"
                                alt="Akkakhel Medical Complex logo"
                            />
                        </div>
                    @endif
                    <div class="brand-copy">
                        <h1>{{ config('app.name', env('APP_NAME', 'AMC HMIS')) }}</h1>
                        <p>Complete hospital workflow — from reception to pharmacy checkout.</p>
                    </div>
                </div>

                <div class="ecg-band" aria-hidden="true">
                    <span class="ecg-label">Live ECG · Monitoring</span>
                    <svg viewBox="0 0 1200 80" preserveAspectRatio="none">
                        <path
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M0,40 L40,40 L55,40 L70,18 L85,62 L100,28 L115,40 L160,40 L175,40 L190,12 L205,68 L220,22 L235,40 L300,40 L315,40 L330,16 L345,64 L360,26 L375,40 L440,40 L455,40 L470,14 L485,66 L500,24 L515,40 L580,40 L595,40 L610,18 L625,62 L640,28 L655,40 L720,40 L735,40 L750,12 L765,68 L780,22 L795,40 L860,40 L875,40 L890,16 L905,64 L920,26 L935,40 L1000,40 L1015,40 L1030,14 L1045,66 L1060,24 L1075,40 L1140,40 L1200,40
                               M1200,40 L1240,40 L1255,40 L1270,18 L1285,62 L1300,28 L1315,40 L1360,40 L1375,40 L1390,12 L1405,68 L1420,22 L1435,40 L1500,40 L1515,40 L1530,16 L1545,64 L1560,26 L1575,40 L1640,40 L1655,40 L1670,14 L1685,66 L1700,24 L1715,40 L1780,40 L1795,40 L1810,18 L1825,62 L1840,28 L1855,40 L1920,40 L1935,40 L1950,12 L1965,68 L1980,22 L1995,40 L2060,40 L2075,40 L2090,16 L2105,64 L2120,26 L2135,40 L2200,40 L2215,40 L2230,14 L2245,66 L2260,24 L2275,40 L2340,40 L2400,40"
                        />
                        <path
                            fill="none"
                            stroke="currentColor"
                            stroke-opacity="0.25"
                            stroke-width="6"
                            d="M0,40 L40,40 L55,40 L70,18 L85,62 L100,28 L115,40 L160,40 L175,40 L190,12 L205,68 L220,22 L235,40 L300,40 L315,40 L330,16 L345,64 L360,26 L375,40 L440,40 L455,40 L470,14 L485,66 L500,24 L515,40 L580,40 L595,40 L610,18 L625,62 L640,28 L655,40 L720,40 L735,40 L750,12 L765,68 L780,22 L795,40 L860,40 L875,40 L890,16 L905,64 L920,26 L935,40 L1000,40 L1015,40 L1030,14 L1045,66 L1060,24 L1075,40 L1140,40 L1200,40
                               M1200,40 L1240,40 L1255,40 L1270,18 L1285,62 L1300,28 L1315,40 L1360,40 L1375,40 L1390,12 L1405,68 L1420,22 L1435,40 L1500,40 L1515,40 L1530,16 L1545,64 L1560,26 L1575,40 L1640,40 L1655,40 L1670,14 L1685,66 L1700,24 L1715,40 L1780,40 L1795,40 L1810,18 L1825,62 L1840,28 L1855,40 L1920,40 L1935,40 L1950,12 L1965,68 L1980,22 L1995,40 L2060,40 L2075,40 L2090,16 L2105,64 L2120,26 L2135,40 L2200,40 L2215,40 L2230,14 L2245,66 L2260,24 L2275,40 L2340,40 L2400,40"
                        />
                    </svg>
                </div>

                <div class="theme-map" aria-label="AMC HMIS product workflow">
                    <p class="theme-map-kicker">Product workflow</p>

                    <div class="theme-row theme-row-primary">
                        <article class="theme-card theme-card-start">
                            <span class="theme-step">01</span>
                            <img src="{{ asset('assets/img/login/icon-reception.svg') }}" alt="" />
                            <strong>Reception</strong>
                            <div class="theme-tags">
                                <span>OPD</span>
                                <span>IPD</span>
                            </div>
                        </article>

                        <span class="theme-connector" aria-hidden="true"></span>

                        <article class="theme-card">
                            <span class="theme-step">02</span>
                            <img src="{{ asset('assets/img/login/icon-doctor.svg') }}" alt="" />
                            <strong>Doctor Checkup</strong>
                            <em>Consultation</em>
                        </article>

                        <span class="theme-connector" aria-hidden="true"></span>

                        <article class="theme-card">
                            <span class="theme-step">03</span>
                            <img src="{{ asset('assets/img/login/icon-clinical.svg') }}" alt="" />
                            <strong>Clinical Exam</strong>
                            <em>Assessment</em>
                        </article>
                    </div>

                    <div class="theme-fork" aria-hidden="true">
                        <span class="theme-fork-line"></span>
                        <span class="theme-fork-label">Decision</span>
                        <span class="theme-fork-line"></span>
                    </div>

                    <div class="theme-row theme-row-branch">
                        <article class="theme-card theme-card-branch">
                            <span class="theme-step">04A</span>
                            <img src="{{ asset('assets/img/login/icon-prescribe.svg') }}" alt="" />
                            <strong>Prescribe Medicines</strong>
                            <em>OPD path</em>
                        </article>

                        <div class="theme-or">
                            <span>or</span>
                        </div>

                        <article class="theme-card theme-card-branch">
                            <span class="theme-step">04B</span>
                            <img src="{{ asset('assets/img/login/icon-admission.svg') }}" alt="" />
                            <strong>Patient Admission</strong>
                            <em>IPD path</em>
                        </article>
                    </div>

                    <div class="theme-merge" aria-hidden="true">
                        <span class="theme-merge-arms"></span>
                        <span class="theme-merge-stem"></span>
                    </div>

                    <div class="theme-row theme-row-end">
                        <article class="theme-card theme-card-end">
                            <span class="theme-step">05</span>
                            <img src="{{ asset('assets/img/login/icon-pharmacy.svg') }}" alt="" />
                            <div class="theme-end-copy">
                                <strong>Pharmacy &amp; Checkout</strong>
                                <em>Dispense medicines · Settle billing · Complete visit</em>
                            </div>
                        </article>
                    </div>
                </div>

                <div class="visual-footer">
                    <span><strong>One platform</strong> for reception, clinical care, admission &amp; pharmacy</span>
                </div>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-card">
                @if($loginLogo ?? null)
                    <div class="login-card-brand">
                        <img src="{{ asset($loginLogo) }}" alt="Akkakhel Medical Complex logo" />
                    </div>
                @endif
                <div class="login-card-kicker">Staff portal</div>
                <h2>Sign in to continue</h2>
                <p class="lead">Sign in to run reception, clinical care, admission, and pharmacy workflows.</p>

                @if(session()->has('error'))
                    <div class="alert-login" role="alert">
                        {{ session()->get('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert-login" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form id="formAuthentication" action="{{ route('custom-authenticate') }}" method="POST" autocomplete="on">
                    @csrf
                    <div class="field">
                        <label for="email">Username</label>
                        <input
                            type="text"
                            id="email"
                            name="username"
                            value="{{ old('username') }}"
                            placeholder="Enter your email or username"
                            autofocus
                            tabindex="1"
                            autocomplete="username"
                            required
                        />
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="password-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                tabindex="2"
                                autocomplete="current-password"
                                required
                            />
                            <button type="button" class="toggle-pass" id="togglePassword" aria-label="Show password" title="Show password" tabindex="3">
                                <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="visitor-row">
                        <input class="form-check-input" name="is_visitor_checked" value="1" type="checkbox" id="is_visitor_checked" tabindex="4" />
                        <label for="is_visitor_checked">Are you a visitor?</label>
                    </div>

                    <button class="btn-signin" type="submit" tabindex="5">Sign in</button>
                </form>

                <div class="login-meta">
                    Authorized personnel only · {{ config('app.name', env('APP_NAME', 'AMC HMIS')) }}
                </div>
                <div class="login-theme-picker" role="group" aria-label="Color theme">
                    <span class="hmis-theme-picker-label">Theme</span>
                    <div class="hmis-theme-picker">
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="blue" title="Blue" aria-label="Blue theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="teal" title="Teal" aria-label="Teal theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="emerald" title="Emerald" aria-label="Emerald theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="indigo" title="Indigo" aria-label="Indigo theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="cyan" title="Cyan" aria-label="Cyan theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="olive" title="Olive" aria-label="Olive theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="orange" title="Orange" aria-label="Orange theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="rose" title="Rose" aria-label="Rose theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="crimson" title="Crimson" aria-label="Crimson theme"></button>
                        <button type="button" class="hmis-theme-swatch" data-hmis-theme-swatch data-theme="slate" title="Slate" aria-label="Slate theme"></button>
                    </div>
                    <div class="hmis-custom-color-row">
                        <label for="loginCustomColorPicker">Custom</label>
                        <input type="color" id="loginCustomColorPicker" data-hmis-color-picker value="#1f5daa" title="Pick custom color" />
                        <input type="text" data-hmis-color-hex value="#1f5daa" maxlength="7" placeholder="#1f5daa" aria-label="Custom hex color" />
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        (function () {
            var user = document.getElementById('email');
            if (user) {
                user.focus();
                try { user.select(); } catch (e) {}
            }

            var btn = document.getElementById('togglePassword');
            var input = document.getElementById('password');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.setAttribute('title', show ? 'Hide password' : 'Show password');
            });
        })();
    </script>
</body>
</html>
