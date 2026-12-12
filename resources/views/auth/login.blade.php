<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>{{ config('app.name', 'Al Maaref Majzoub Library') }}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=Manrope:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
html, body {
    min-height: 100%;
    margin: 0;
}

body {
    font-family: 'Manrope', sans-serif;
    background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.16), transparent 26%),
        radial-gradient(circle at bottom right, rgba(16, 185, 129, 0.14), transparent 28%),
        linear-gradient(145deg, #071018 0%, #0f172a 48%, #111827 100%);
    color: #f8fafc;
}

.login-shell {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 32px 18px;
    position: relative;
    overflow: hidden;
}

.login-orb {
    position: absolute;
    border-radius: 999px;
    filter: blur(120px);
    opacity: 0.22;
    pointer-events: none;
}

.login-orb-one {
    width: 340px;
    height: 340px;
    background: rgba(14, 165, 233, 0.55);
    top: -80px;
    left: -60px;
}

.login-orb-two {
    width: 360px;
    height: 360px;
    background: rgba(16, 185, 129, 0.38);
    bottom: -140px;
    right: -80px;
}

.login-grid {
    width: min(1120px, 100%);
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: 1.05fr 0.95fr;
    border-radius: 32px;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(255, 255, 255, 0.82);
    backdrop-filter: blur(18px);
    box-shadow: 0 24px 80px rgba(2, 8, 23, 0.38);
}

.login-brand,
.login-panel {
    padding: 48px;
}

.login-brand {
    background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.94), rgba(241, 245, 249, 0.94)),
        radial-gradient(circle at top right, rgba(56, 189, 248, 0.14), transparent 32%),
        radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.14), transparent 30%);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 100%;
    color: #081018;
}

.brand-kicker {
    font: 500 0.72rem 'DM Mono', monospace;
    letter-spacing: 0.22em;
    color: #38bdf8;
    text-transform: uppercase;
    margin-bottom: 16px;
}

.brand-title {
    font-family: 'Syne', sans-serif;
    font-size: clamp(2rem, 4vw, 3.5rem);
    line-height: 1.05;
    margin: 0 0 18px;
    max-width: 460px;
}

.brand-copy {
    color: #0f172a;
    font-size: 1rem;
    line-height: 1.75;
    max-width: 500px;
    margin: 0;
}

.brand-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-top: 32px;
}

.brand-stat {
    padding: 18px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.78);
    border: 1px solid rgba(148, 163, 184, 0.2);
}

.brand-stat-label {
    display: block;
    color: #0f172a;
    font-size: 0.72rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.brand-stat-value {
    display: block;
    font-family: 'Syne', sans-serif;
    font-size: 1.25rem;
    color: #081018;
}

.brand-footer {
    margin-top: 36px;
    padding-top: 18px;
    border-top: 1px solid rgba(148, 163, 184, 0.2);
    color: #081018;
    font-size: 0.9rem;
}

.login-panel {
    background: rgba(255, 255, 255, 0.94);
    display: flex;
    align-items: center;
}

.login-card {
    width: 100%;
    max-width: 420px;
    margin: 0 auto;
}

.login-title {
    font-family: 'Syne', sans-serif;
    font-size: 2rem;
    margin: 0 0 10px;
    color: #081018;
}

.login-copy {
    color: #081018;
    margin: 0 0 28px;
    line-height: 1.7;
}

.field-label {
    display: block;
    margin-bottom: 10px;
    color: #081018;
    font-size: 0.74rem;
    text-transform: uppercase;
    letter-spacing: 0.12em;
}

.login-input {
    width: 100%;
    border-radius: 16px;
    padding: 14px 16px;
    background: rgba(15, 23, 42, 0.88);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #f8fafc;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}

.login-input::placeholder {
    color: #64748b;
}

.login-input:focus {
    outline: none;
    border-color: rgba(56, 189, 248, 0.6);
    box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.12);
    transform: translateY(-1px);
}

.login-btn {
    width: 100%;
    border: none;
    border-radius: 16px;
    padding: 14px 18px;
    font-weight: 700;
    color: #081018;
    background: linear-gradient(135deg, #38bdf8, #10b981);
    box-shadow: 0 18px 32px rgba(16, 185, 129, 0.18);
    transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
}

.login-btn:hover {
    transform: translateY(-2px);
    filter: brightness(1.03);
    box-shadow: 0 24px 36px rgba(16, 185, 129, 0.24);
}

.login-btn:active {
    transform: translateY(0);
}

.input-error {
    margin-top: 8px;
    color: #fda4af;
    font-size: 0.88rem;
}

.login-alert {
    border-radius: 16px;
    padding: 14px 16px;
    margin-bottom: 18px;
    border: 1px solid rgba(248, 113, 113, 0.28);
    background: rgba(127, 29, 29, 0.28);
    color: #fecaca;
}

.capsule {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.82);
    border: 1px solid rgba(148, 163, 184, 0.18);
    color: #081018;
    font-size: 0.82rem;
    margin-bottom: 20px;
}

.capsule-dot {
    width: 8px;
    height: 8px;
    border-radius: 999px;
    background: #10b981;
    box-shadow: 0 0 0 6px rgba(16, 185, 129, 0.12);
}

@media (max-width: 991px) {
    .login-grid {
        grid-template-columns: 1fr;
    }

    .login-brand,
    .login-panel {
        padding: 32px 24px;
    }

    .brand-stats {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 575px) {
    .login-shell {
        padding: 16px;
    }

    .login-brand,
    .login-panel {
        padding: 24px 18px;
    }

    .login-title {
        font-size: 1.7rem;
    }
}

/* Burgundy visual system used throughout the application. */
body { background:#f4f5f7;color:#20242c; }
*, *::before, *::after { box-sizing:border-box; }
html, body { width:100%;max-width:100%;overflow-x:hidden; }
.login-shell { padding:0; }
.login-orb { display:none; }
.login-grid { width:min(1080px,calc(100% - 36px));min-height:610px;grid-template-columns:1.05fr .95fr;border:1px solid #d9dde3;border-radius:2px;overflow:hidden;background:#fff;box-shadow:0 18px 48px rgba(32,36,44,.12); }
.login-brand { background:#6f1028;color:#fff;border:0;border-radius:0;box-shadow:none; }
.brand-kicker { color:#f1c8d3; }
.brand-title,.brand-stat-value { color:#fff; }
.brand-copy,.brand-footer,.brand-stat-label { color:rgba(255,255,255,.74); }
.brand-stat { background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.18);border-radius:2px; }
.login-panel { background:#fff;border:0;border-radius:0;box-shadow:none; }
.login-card { background:#fff;border:0;border-radius:0;box-shadow:none;padding:12px; }
.capsule { color:#6f1028;background:#f6e9ed;border-color:#cda9b4;border-radius:2px; }
.capsule-dot { background:#6f1028;box-shadow:none; }
.login-title { color:#20242c; }
.login-copy { color:#66707d; }
.field-label { color:#4a535f; }
.login-input { background:#fff;color:#20242c;border-color:#bcc3cc;border-radius:2px;box-shadow:none; }
.login-input:focus { border-color:#6f1028;box-shadow:0 0 0 3px rgba(111,16,40,.12); }
.login-btn { background:#6f1028;border:1px solid #6f1028;border-radius:2px;box-shadow:none;color:#fff; }
.login-btn:hover { background:#5a0b20;transform:none;box-shadow:none; }
@media (max-width: 991px) {
    .login-grid { grid-template-columns:minmax(0,1fr);width:min(620px,calc(100% - 28px));min-width:0;max-width:calc(100vw - 28px); }
    .login-brand { min-height:280px; }
    .login-brand,.login-panel,.login-card,.login-brand > div { min-width:0;max-width:100%; }
    .brand-title,.brand-copy,.brand-footer,.brand-stat-value { max-width:100%;overflow-wrap:anywhere; }
}
@media (max-width: 575px) {
    .login-grid { width:calc(100vw - 20px);max-width:calc(100vw - 20px);min-height:0;margin:10px auto; }
    .login-brand,.login-panel { padding:24px 18px; }
    .login-brand > *, .login-panel > *, .brand-stats, .brand-stat { min-width:0;max-width:100%; }
    .brand-title { font-size:clamp(1.75rem,9vw,2.25rem);line-height:1.12; }
    .brand-copy { font-size:.92rem;line-height:1.6; }
    .brand-stats { margin-top:22px;gap:10px; }
    .brand-stat { padding:15px; }
    .brand-footer { margin-top:24px; }
    .login-card { padding:0; }
}
</style>
</head>
<body>

<div class="login-shell">
    <div class="login-orb login-orb-one"></div>
    <div class="login-orb login-orb-two"></div>

    <div class="login-grid">
        <section class="login-brand">
            <div>
                <div class="brand-kicker">Library Workflow</div>
                <h1 class="brand-title">Al Maaref Majzoub Library</h1>
                <p class="brand-copy">
                    One focused workspace for inventory, invoices, supplier follow-up, customer tracking, and daily operations.
                </p>

                <div class="brand-stats">
                    <div class="brand-stat">
                        <span class="brand-stat-label">Inventory</span>
                        <span class="brand-stat-value">Audit + Delivery</span>
                    </div>
                    <div class="brand-stat">
                        <span class="brand-stat-label">Finance</span>
                        <span class="brand-stat-value">Invoices + Cashbox</span>
                    </div>
                    <div class="brand-stat">
                        <span class="brand-stat-label">Reports</span>
                        <span class="brand-stat-value">Sales + Suppliers</span>
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                Built for faster receiving, selling, and stock control in one place.
            </div>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <div class="capsule">
                    <span class="capsule-dot"></span>
                    <span>Secure staff access</span>
                </div>

                <h2 class="login-title">Welcome back</h2>
                <p class="login-copy">Sign in to continue to your dashboard and daily workflow.</p>

                @if($errors->any() && !$errors->has('email') && !$errors->has('password'))
                    <div class="login-alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="/login">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="field-label">Email Address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email', 'majzoub@library.com') }}"
                            class="login-input"
                            placeholder="you@example.com"
                            autocomplete="email"
                            required
                        >
                        @error('email')
                            <div class="input-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password" class="field-label">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            value="123456"
                            class="login-input"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <div class="input-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="login-btn">Login</button>
                </form>
            </div>
        </section>
    </div>
</div>

</body>
</html>
