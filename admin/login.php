<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/staff-auth.php";

staff_auth_start_session();

if (staff_auth_current_user() !== null) {
    $role = staff_auth_current_user()["role"];

    $dashboards = [
        "admin" => "dashboard/admin.php",
        "developer" => "dashboard/developer.php",
        "executive" => "dashboard/executive.php",
        "affiliate" => "dashboard/affiliate.php"
    ];

    if (isset($dashboards[$role])) {
        header("Location: " . $dashboards[$role]);
        exit;
    }
}

$error = isset($_GET["error"]);
$csrf = staff_auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AquaSoft Staff Portal | AquaSoft Enterprises</title>
    <style>
        :root {
            color-scheme: light;
            font-family: "Segoe UI", Arial, sans-serif;
            color: #15334a;
            background: #f2f8fb;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }

        * { box-sizing: border-box; }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            padding: 28px 0;
            background:
                radial-gradient(ellipse at 12% 18%, #dff3ff 0, #dff3ff00 38%),
                linear-gradient(135deg, #f8fbfe, #eef7fc);
        }

        button, input { font: inherit; }

        .portal-layout {
            display: grid;
            width: min(1380px, calc(100% - 72px));
            min-height: min(820px, calc(100vh - 56px));
            margin: 0 auto;
            overflow: hidden;
            grid-template-columns: minmax(0, 1.04fr) minmax(440px, .96fr);
            border: 1px solid #e0edf3;
            border-radius: 22px;
            background: #fff;
            box-shadow: 0 18px 55px #1847681c;
        }

        .brand-panel {
            position: relative;
            display: flex;
            min-width: 0;
            flex-direction: column;
            overflow: hidden;
            padding: clamp(28px, 3.5vw, 52px) clamp(28px, 4vw, 58px) 0;
            background:
                radial-gradient(ellipse at 2% 2%, #fff 0, #fff0 39%),
                linear-gradient(148deg, #eaf8ff 0%, #d7f0fb 54%, #c2e9f4 100%);
        }

        .brand-panel::before,
        .brand-panel::after {
            position: absolute;
            z-index: 0;
            border: 1px solid #fff9;
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .brand-panel::before {
            top: -190px;
            right: -190px;
            width: 490px;
            height: 490px;
            box-shadow: 0 0 0 26px #ffffff38, 0 0 0 52px #ffffff24;
        }

        .brand-panel::after {
            right: -90px;
            bottom: 86px;
            left: -150px;
            height: 115px;
            border-color: #42bed453;
            transform: rotate(-5deg);
        }

        .brand-header,
        .brand-copy,
        .product-stage,
        .feature-list {
            position: relative;
            z-index: 1;
        }

        .brand-header {
            display: block;
            margin-bottom: clamp(13px, 2vh, 22px);
        }

        .brand-logo {
            display: block;
            width: clamp(175px, 17vw, 214px);
            height: auto;
            mix-blend-mode: multiply;
        }

        .brand-tagline {
            margin: 3px 0 0 52px;
            color: #173c60;
            font-size: 12px;
            font-style: italic;
            font-weight: 650;
            letter-spacing: .15px;
        }

        .brand-copy { max-width: 600px; }

        .brand-copy h2 {
            max-width: 540px;
            margin: 0;
            color: #103a5b;
            font-size: clamp(29px, 3.2vw, 45px);
            font-weight: 720;
            letter-spacing: -1.6px;
            line-height: 1.12;
        }

        .brand-copy p {
            margin: 10px 0 0;
            color: #537188;
            font-size: clamp(14px, 1.3vw, 17px);
            line-height: 1.55;
        }

        .brand-copy p strong { color: #147c95; font-weight: 650; }

        .product-stage {
            position: relative;
            display: flex;
            height: clamp(275px, 39vh, 390px);
            min-height: 0;
            flex: 1;
            align-items: stretch;
            justify-content: stretch;
            overflow: hidden;
            margin: 12px -18px 0;
            border-radius: 13px 13px 0 0;
        }

        .product-stage::before {
            position: absolute;
            z-index: 1;
            top: 0;
            right: 0;
            bottom: 0;
            width: 38%;
            background: linear-gradient(90deg, #e0f3fb00 0%, #d8eff9 52%);
            content: "";
            pointer-events: none;
        }

        .product-stage::after {
            position: absolute;
            right: 10%;
            bottom: 8%;
            left: 10%;
            height: 12%;
            border-radius: 50%;
            background: #54bfd933;
            content: "";
            filter: blur(16px);
            pointer-events: none;
        }

        .product-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 12% center;
            filter: saturate(.98);
            transform: scale(1.25);
            transform-origin: left center;
            animation: purifier-arrive .65s ease-out both;
        }

        .feature-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin: 0 -58px;
            padding: 13px clamp(20px, 3vw, 42px);
            background: linear-gradient(100deg, #06456b, #087da0 68%, #0799b2);
            list-style: none;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #fff;
            font-size: 11px;
            font-weight: 650;
        }

        .feature-icon {
            display: grid;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            place-items: center;
            border: 1px solid #8ce4eb;
            border-radius: 50%;
            background: #ffffff10;
            color: #c9fbff;
        }

        .feature-icon svg { width: 17px; height: 17px; }

        .auth-panel {
            position: relative;
            display: flex;
            min-width: 0;
            flex-direction: column;
            justify-content: center;
            padding: clamp(32px, 4.5vw, 68px);
            background: #fff;
        }

        .mobile-branding { display: none; }

        .auth-content {
            width: 100%;
            max-width: 430px;
            margin: 0 auto;
        }

        .portal-icon {
            display: grid;
            width: 58px;
            height: 58px;
            margin: 0 auto 18px;
            place-items: center;
            border: 1px solid #d5efed;
            border-radius: 17px;
            background: #effaf8;
            color: #07948d;
        }

        .portal-icon svg { width: 29px; height: 29px; }

        .auth-heading {
            margin: 0;
            color: #123a56;
            font-size: clamp(27px, 2.6vw, 35px);
            font-weight: 720;
            letter-spacing: -1px;
            line-height: 1.2;
            text-align: center;
        }

        .auth-subheading {
            margin: 9px 0 0;
            color: #178b92;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .3px;
            text-align: center;
        }

        .auth-description {
            margin: 14px 0 28px;
            color: #778798;
            font-size: 14px;
            line-height: 1.6;
            text-align: center;
        }

        .error {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            margin-bottom: 18px;
            padding: 13px 15px;
            border: 1px solid #f1c7c7;
            border-radius: 10px;
            background: #fff4f3;
            color: #9b3838;
            font-size: 13px;
            line-height: 1.45;
        }

        .error svg { width: 17px; height: 17px; flex: 0 0 17px; margin-top: 1px; }

        .field { margin-top: 18px; }

        .field label {
            display: block;
            margin-bottom: 8px;
            color: #344f63;
            font-size: 13px;
            font-weight: 650;
        }

        .input-wrap { position: relative; }

        .input-icon {
            position: absolute;
            top: 50%;
            left: 15px;
            width: 18px;
            height: 18px;
            color: #6b95a9;
            pointer-events: none;
            transform: translateY(-50%);
        }

        .field input {
            display: block;
            width: 100%;
            height: 54px;
            padding: 0 48px;
            border: 1px solid #d8e2e9;
            border-radius: 11px;
            outline: none;
            background: #fbfdfe;
            color: #19394f;
            font-size: 14px;
            transition: border-color .16s ease, box-shadow .16s ease, background-color .16s ease;
        }

        .field input::placeholder { color: #9aa8b4; }
        .field input:hover { border-color: #b7cbd4; }
        .field input:focus { border-color: #20a6a0; background: #fff; box-shadow: 0 0 0 4px #21a89e1c; }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 10px;
            display: grid;
            width: 36px;
            height: 36px;
            padding: 0;
            place-items: center;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #71899a;
            cursor: pointer;
            transform: translateY(-50%);
        }

        .password-toggle:hover { background: #edf7f7; color: #087e83; }
        .password-toggle:focus-visible { outline: 3px solid #24a69e66; outline-offset: 1px; }
        .password-toggle svg { width: 18px; height: 18px; }
        .eye-slash { transition: opacity .15s ease; }
        .password-toggle.is-visible .eye-slash { opacity: 0; }

        .submit-button {
            display: flex;
            width: 100%;
            min-height: 55px;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 25px;
            border: 0;
            border-radius: 11px;
            background: #078b87;
            box-shadow: 0 7px 16px #078b8730;
            color: #fff;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            transition: background-color .16s ease, box-shadow .16s ease, transform .16s ease;
        }

        .submit-button:hover { background: #067975; box-shadow: 0 9px 20px #078b8740; transform: translateY(-1px); }
        .submit-button:focus-visible { outline: 3px solid #22a8a266; outline-offset: 3px; }
        .submit-button:active { transform: translateY(0); }
        .submit-button svg { width: 19px; height: 19px; }

        .security-notice {
            display: flex;
            min-height: 46px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            margin-top: 19px;
            border: 1px solid #d8eeeb;
            border-radius: 10px;
            background: #f1faf8;
            color: #33766f;
            font-size: 12px;
            font-weight: 650;
        }

        .security-notice svg { width: 17px; height: 17px; color: #078b87; }

        .portal-footer {
            margin: 36px auto 0;
            color: #92a0ab;
            font-size: 11px;
            letter-spacing: .15px;
            text-align: center;
        }

        @keyframes purifier-arrive {
            from { opacity: 0; transform: scale(1.25) translateY(10px); }
            to { opacity: 1; transform: scale(1.25) translateY(-2px); }
        }

        @media (max-width: 900px) {
            body { padding: 20px 0; }
            .portal-layout {
                width: calc(100% - 40px);
                min-height: calc(100vh - 40px);
                grid-template-columns: minmax(0, 1fr) minmax(380px, .95fr);
            }
            .brand-panel { padding-right: 34px; padding-left: 34px; }
            .brand-logo { width: 185px; }
            .brand-tagline { margin-left: 43px; }
            .brand-copy h2 { font-size: 30px; }
            .feature-list { margin-right: -34px; margin-left: -34px; }
            .auth-panel { padding: 38px; }
        }

        @media (max-width: 700px) {
            body { padding: 0; background: #f1f8fb; }
            .portal-layout {
                display: flex;
                width: 100%;
                min-height: 100vh;
                margin: 0;
                flex-direction: column;
                overflow: visible;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .brand-panel {
                min-height: auto;
                padding: 10px 20px;
                background:
                    radial-gradient(ellipse at 85% 22%, #ffffffbd 0, #fff0 42%),
                    linear-gradient(155deg, #eaf8ff 0%, #d6f1f8 68%, #c5eaf2 100%);
            }
            .brand-panel::before { top: -205px; right: -240px; width: 390px; height: 390px; }
            .brand-panel::after { right: -60px; bottom: 20px; left: -70px; height: 65px; }
            .brand-header { display: flex; align-items: center; flex-direction: column; gap: 0; margin-bottom: 3px; }
            .brand-logo { width: clamp(125px, 37vw, 145px); }
            .brand-tagline { margin: 0; font-size: 11px; }
            .brand-copy { display: none; }
            .product-stage { height: clamp(138px, 37vw, 190px); flex: 0 0 auto; margin: 1px -10px 0; border-radius: 12px; }
            .product-stage::before { width: 34%; }
            .product-image {
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: 8% center;
                animation: none;
                transform: scaleX(1.65);
            }
            .feature-list { display: none; }
            .auth-panel { flex: 1; justify-content: flex-start; padding: 14px 20px 12px; }
            .auth-content { max-width: 430px; }
            .portal-icon { width: 44px; height: 44px; margin-bottom: 8px; border-radius: 14px; }
            .portal-icon svg { width: 22px; height: 22px; }
            .auth-heading { font-size: 25px; }
            .auth-subheading { margin-top: 5px; }
            .auth-description { margin: 7px 0 14px; font-size: 13px; line-height: 1.4; }
            .field { margin-top: 10px; }
            .field label { margin-bottom: 6px; }
            .field input { height: 48px; }
            .submit-button { min-height: 49px; margin-top: 15px; }
            .security-notice { min-height: 40px; margin-top: 12px; }
            .portal-footer { margin: auto auto 0; padding-top: 14px; }
        }

        @media (max-width: 380px) {
            .brand-panel { padding-right: 17px; padding-left: 17px; }
            .brand-logo { width: 132px; }
            .brand-tagline { font-size: 10px; }
            .auth-panel { padding-right: 18px; padding-left: 18px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>
    <main class="portal-layout">
        <section class="brand-panel" aria-label="AquaSoft water purification">
            <header class="brand-header">
                <img
                    class="brand-logo"
                    src="../home_aquasoft_enterprises/images/aquasoft-logo.png"
                    alt="AquaSoft Enterprises"
                >
                <p class="brand-tagline">Pure Water. Better Life.</p>
            </header>

            <div class="brand-copy">
                <h2>Advanced Water Purification Solutions</h2>
                <p>For a <strong>Healthier &amp; Happier Tomorrow</strong></p>
            </div>

            <div class="product-stage">
                <img
                    class="product-image"
                    src="../home_aquasoft_enterprises/images/AquaSoft Water Purification Solutions.png"
                    alt="AquaSoft water purifier with water splash"
                    fetchpriority="high"
                >
            </div>

            <ul class="feature-list" aria-label="AquaSoft values">
                <li class="feature-item">
                    <span class="feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3 19 6v5c0 4.5-2.9 7.8-7 10-4.1-2.2-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                    <span>Trusted Brand</span>
                </li>
                <li class="feature-item">
                    <span class="feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/><path d="m5 5-2 2m16-2 2 2"/>
                        </svg>
                    </span>
                    <span>Innovative Technology</span>
                </li>
                <li class="feature-item">
                    <span class="feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 4c-8 0-14 3.8-14 10a6 6 0 0 0 6 6c6.2 0 8-8 8-16Z"/><path d="M4 21c3-5 7-8 12-11"/>
                        </svg>
                    </span>
                    <span>Healthier Living</span>
                </li>
            </ul>
        </section>

        <section class="auth-panel" aria-labelledby="portal-title">
            <div class="auth-content">
                <div class="portal-icon" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="16" cy="10" r="5"/>
                        <path d="M6.5 26v-2a9.5 9.5 0 0 1 19 0v2"/>
                        <path d="m22 18 2.5 1.2L27 18v4.4c0 2-1.1 3.6-2.5 4.6-1.4-1-2.5-2.6-2.5-4.6V18Z"/>
                    </svg>
                </div>
                <h1 class="auth-heading" id="portal-title">AquaSoft Staff Portal</h1>
                <p class="auth-subheading">Secure Portal Access</p>
                <p class="auth-description">Sign in securely to access your authorized workspace.</p>

                <?php if ($error): ?>
                    <div class="error" role="alert">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/>
                        </svg>
                        <span>Invalid login details or inactive account.</span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login-process.php">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrf, ENT_QUOTES, "UTF-8") ?>">

                    <div class="field">
                        <label for="email">Email Address</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>
                            </svg>
                            <input type="email" id="email" name="email"
                                   autocomplete="username" placeholder="name@company.com" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/><path d="M12 14v3"/>
                            </svg>
                            <input type="password" id="password" name="password"
                                   autocomplete="current-password" placeholder="Enter your password" required>
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                    <path class="eye-slash" d="m4 4 16 16"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button class="submit-button" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                        </svg>
                        <span>Sign In Securely</span>
                    </button>
                </form>

                <div class="security-notice">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 20 6v5c0 5-3.5 8.3-8 10-4.5-1.7-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/>
                    </svg>
                    <span>Authorized Staff Only</span>
                </div>
            </div>

            <footer class="portal-footer">AquaSoft Enterprises <span aria-hidden="true">|</span> Staff Portal</footer>
        </section>
    </main>
    <script>
        const passwordInput = document.getElementById("password");
        const passwordToggle = document.querySelector(".password-toggle");

        passwordToggle.addEventListener("click", () => {
            const isVisible = passwordInput.type === "text";
            passwordInput.type = isVisible ? "password" : "text";
            passwordToggle.classList.toggle("is-visible", !isVisible);
            passwordToggle.setAttribute("aria-label", isVisible ? "Show password" : "Hide password");
            passwordToggle.setAttribute("aria-pressed", String(!isVisible));
        });
    </script>
</body>
</html>
