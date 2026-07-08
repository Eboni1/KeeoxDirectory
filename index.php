<?php
session_start();

// Include database connection
require_once 'db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Prepare statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, username, password, email, full_name, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verify password and check if user is active
        if (password_verify($password, $user['password']) && $user['status'] === 'active') {
            $_SESSION['logged_in'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password';
        }
    } else {
        $error = 'Invalid username or password';
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KeeoX</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --blue: #0d6efd;
            --blue-dark: #0a58ca;
            --blue-deep: #0d3480;
            --gold: #f5c518;
            --gold-dark: #e6a800;
        }

        html, body {
            height: 100%;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--blue);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* ─── TOPBAR ─────────────────────────────────────────── */
        .topbar {
            width: 100%;
            height: clamp(90px, 9vh, 150px);
            background: var(--blue);
            border-bottom: 3px solid var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 clamp(20px, 3vw, 50px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            position: relative;
            z-index: 20;
            flex-shrink: 0;
        }

        .logo { height: clamp(56px, 6vh, 100px); width: auto; object-fit: contain; }

        /* Small staff-access icon, tucked in the corner — this is not a
           public-facing control, so it should not compete with the CTA. */
        .admin-access {
            position: absolute;
            right: clamp(16px, 2vw, 36px);
            top: 50%;
            transform: translateY(-50%);
            width: clamp(44px, 4vh, 64px);
            height: clamp(44px, 4vh, 64px);
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        .admin-access:hover { background: rgba(255,255,255,0.18); transform: translateY(-50%) scale(1.05); }
        .admin-access svg { width: 50%; height: 50%; fill: var(--gold); }

        /* ─── LOGIN MODAL (staff / admin) ───────────────────── */
        .login-modal {
            position: fixed;
            inset: 0;
            background: rgba(6, 20, 60, 0.72);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
            z-index: 100;
        }
        .login-modal.active { opacity: 1; pointer-events: auto; }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 36px 32px;
            width: min(90vw, 420px);
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
            position: relative;
            transform: translateY(12px);
            transition: transform 0.25s ease;
        }
        .login-modal.active .login-card { transform: translateY(0); }

        .login-close {
            position: absolute;
            top: 14px; right: 16px;
            background: none;
            border: none;
            font-size: 22px;
            line-height: 1;
            color: #999;
            cursor: pointer;
        }
        .login-close:hover { color: #333; }

        .login-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--blue);
            margin-bottom: 4px;
        }
        .login-subtitle {
            font-size: 13px;
            color: #888;
            margin-bottom: 20px;
        }

        .error-inline {
            background: #fee;
            color: #c33;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 14px;
        }

        .form-inline { display: flex; flex-direction: column; gap: 12px; }

        .form-inline input {
            padding: 12px 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            width: 100%;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-inline input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(245, 197, 24, 0.2);
        }
        .form-inline input::placeholder { color: #999; }

        .btn-login {
            padding: 12px 16px;
            background: var(--gold);
            color: var(--blue);
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 4px;
        }
        .btn-login:hover { background: var(--gold-dark); transform: translateY(-1px); box-shadow: 0 4px 8px rgba(245,197,24,0.3); }

        /* ─── KIOSK ANIMATION AREA ───────────────────────────── */

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes pulse-ring {
            0%   { transform: scale(0.85); opacity: 0.9; }
            70%  { transform: scale(1.15); opacity: 0.3; }
            100% { transform: scale(0.85); opacity: 0; }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50%       { transform: translateY(-12px); }
        }
        @keyframes scanline {
            0%   { top: 0%; }
            100% { top: 100%; }
        }
        @keyframes ticker {
            0%   { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        @keyframes blink-dot {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.2; }
        }
        @keyframes orbit {
            0%   { transform: rotate(0deg)    translateX(var(--orbit-r, 90px)) rotate(0deg); }
            100% { transform: rotate(360deg)  translateX(var(--orbit-r, 90px)) rotate(-360deg); }
        }
        @keyframes counterOrbit {
            0%   { transform: rotate(0deg)    translateX(var(--orbit-r2, 60px)) rotate(0deg); }
            100% { transform: rotate(-360deg) translateX(var(--orbit-r2, 60px)) rotate(360deg); }
        }
        @keyframes rotateRing {
            0%   { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .kiosk-wrapper {
            flex: 1;
            background: var(--blue);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
            min-height: 0;
        }

        .scan-overlay {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(to bottom, rgba(245,197,24,0.15), transparent);
            animation: scanline 4s linear infinite;
            pointer-events: none;
            z-index: 10;
        }

        .bg-grid {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
            z-index: 1;
        }

        .bg-glow {
            position: absolute;
            width: 45vw; height: 45vw;
            max-width: 700px; max-height: 700px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(245,197,24,0.08) 0%, transparent 65%);
            right: -10vw; top: -8vh;
            pointer-events: none;
            z-index: 1;
        }

        /* ─── MAIN STAGE (vertical stack — built for a tall portrait
               canvas rather than a left/right split) ─────────────── */
        .main-stage {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: clamp(30px, 5vh, 70px) clamp(30px, 6vw, 100px);
            gap: clamp(22px, 3vh, 44px);
            position: relative;
            z-index: 2;
            min-height: 0;
        }

        .welcome-eyebrow {
            font-size: clamp(14px, 1vw, 20px);
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            animation: fadeInUp 0.8s ease both;
        }

        .live-dot {
            width: 9px; height: 9px;
            background: var(--gold);
            border-radius: 50%;
            animation: blink-dot 1.4s ease-in-out infinite;
            flex-shrink: 0;
        }

        /* Orbit visual now sits centered above the headline as a hero
           flourish, sized to leave plenty of room for the text below it */
        .right-visual {
            width: clamp(220px, 16vw, 340px);
            height: clamp(220px, 16vw, 340px);
            position: relative;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeInUp 0.8s 0.15s ease both;
        }

        .orbit-ring {
            position: absolute;
            border-radius: 50%;
            border: 1px dashed rgba(245,197,24,0.3);
        }
        .ring-outer { width: 100%; height: 100%; animation: rotateRing 18s linear infinite; }
        .ring-mid   { width: 66%; height: 66%; animation: rotateRing 12s linear infinite reverse; }

        .orbit-dot {
            --orbit-r: clamp(75px, 5.4vw, 115px);
            position: absolute;
            width: 12px; height: 12px;
            background: var(--gold);
            border-radius: 50%;
            top: 50%; left: 50%;
            margin: -6px 0 0 -6px;
            animation: orbit 6s linear infinite;
        }
        .orbit-dot-2 {
            --orbit-r2: clamp(50px, 3.6vw, 78px);
            position: absolute;
            width: 8px; height: 8px;
            background: rgba(255,255,255,0.7);
            border-radius: 50%;
            top: 50%; left: 50%;
            margin: -4px 0 0 -4px;
            animation: counterOrbit 4s linear infinite;
        }

        .center-icon {
            width: 38%; height: 38%;
            background: rgba(245,197,24,0.15);
            border: 2px solid rgba(245,197,24,0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: float 3s ease-in-out infinite;
            z-index: 3;
        }
        .center-icon svg { width: 48%; height: 48%; fill: var(--gold); }

        .welcome-heading {
            font-size: clamp(46px, 5.2vw, 108px);
            font-weight: 700;
            color: #ffffff;
            line-height: 1.12;
            animation: fadeInUp 0.8s 0.1s ease both;
        }

        .welcome-sub {
            font-size: clamp(18px, 1.6vw, 32px);
            color: rgba(255,255,255,0.72);
            line-height: 1.6;
            max-width: min(80vw, 900px);
            animation: fadeInUp 0.8s 0.2s ease both;
        }

        .cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            background: var(--gold);
            color: var(--blue);
            font-size: clamp(20px, 1.7vw, 32px);
            font-weight: 700;
            padding: clamp(20px, 2vh, 30px) clamp(36px, 3.2vw, 64px);
            border-radius: 14px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            position: relative;
            animation: fadeInUp 0.8s 0.3s ease both;
            margin: clamp(4px, 1vh, 12px) 0;
        }
        .cta-btn:hover { background: var(--gold-dark); transform: scale(1.03); }

        .btn-pulse {
            position: absolute;
            inset: 0;
            border-radius: 14px;
            border: 2px solid var(--gold);
            animation: pulse-ring 2s ease-out infinite;
        }

        .btn-arrow { font-size: 1.1em; line-height: 1; }

        .service-pills {
            display: flex;
            gap: clamp(10px, 1.1vw, 18px);
            flex-wrap: wrap;
            justify-content: center;
            max-width: min(85vw, 1000px);
        }

        .pill {
            background: rgba(255,255,255,0.12);
            color: rgba(255,255,255,0.85);
            font-size: clamp(15px, 1.15vw, 22px);
            font-weight: 500;
            padding: clamp(10px, 1.1vh, 16px) clamp(18px, 1.8vw, 28px);
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,0.2);
            letter-spacing: 0.3px;
            animation: fadeInUp 0.7s ease both;
        }
        .pill:nth-child(1) { animation-delay: 0.45s; }
        .pill:nth-child(2) { animation-delay: 0.6s; }
        .pill:nth-child(3) { animation-delay: 0.75s; }
        .pill:nth-child(4) { animation-delay: 0.9s; }

        /* Ticker */
        .ticker-bar {
            background: var(--gold);
            height: clamp(48px, 5.2vh, 80px);
            display: flex;
            align-items: center;
            overflow: hidden;
            position: relative;
            z-index: 2;
            flex-shrink: 0;
        }

        .ticker-label {
            background: var(--blue-dark);
            color: var(--gold);
            font-size: clamp(12px, 0.95vw, 17px);
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 0 clamp(14px, 1.6vw, 26px);
            height: 100%;
            display: flex;
            align-items: center;
            white-space: nowrap;
            flex-shrink: 0;
            z-index: 2;
        }

        .ticker-track { overflow: hidden; flex: 1; }

        .ticker-text {
            display: inline-block;
            white-space: nowrap;
            color: var(--blue-deep);
            font-size: clamp(15px, 1.3vw, 24px);
            font-weight: 600;
            animation: ticker 26s linear infinite;
            padding-left: 40px;
        }

        .ticker-sep { color: var(--blue); margin: 0 24px; font-size: 1.2em; }

        /* Fallback for browser testing / very small windows */
        @media (max-width: 480px) {
            .service-pills { gap: 8px; }
            .login-card { padding: 28px 22px; }
        }
    </style>
</head>
<body>

    <!-- ── TOPBAR ─────────────────────────────────────────────── -->
    <div class="topbar">
        <img src="img/trans_logo.png" alt="KeeoX Logo" class="logo">

        <!-- Staff/admin access — intentionally unobtrusive, this is not
             meant for the public browsing the directory -->
        <div class="admin-access" onclick="toggleLoginModal(true)" role="button" aria-label="Staff login">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2a5 5 0 00-5 5v3H6a1 1 0 00-1 1v9a1 1 0 001 1h12a1 1 0 001-1v-9a1 1 0 00-1-1h-1V7a5 5 0 00-5-5zm-3 8V7a3 3 0 016 0v3H9zm3 4a1.5 1.5 0 011.5 1.5c0 .6-.35 1.11-.85 1.36l.2 1.64h-1.7l.2-1.64a1.5 1.5 0 01.65-2.86z"/>
            </svg>
        </div>
    </div>

    <!-- ── STAFF LOGIN MODAL ─────────────────────────────────── -->
    <div class="login-modal<?php echo $error ? ' active' : ''; ?>" id="loginModal" onclick="if(event.target===this) toggleLoginModal(false)">
        <div class="login-card">
            <button type="button" class="login-close" onclick="toggleLoginModal(false)">&times;</button>
            <div class="login-title">Staff Login</div>
            <div class="login-subtitle">For authorized personnel only</div>

            <?php if ($error): ?>
                <div class="error-inline"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="form-inline">
                <input type="text" id="username" name="username" placeholder="Username" required>
                <input type="password" id="password" name="password" placeholder="Password" required>
                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>
    </div>

    <!-- ── KIOSK HERO AREA ───────────────────────────────────── -->
    <div class="kiosk-wrapper">
        <div class="scan-overlay"></div>
        <div class="bg-grid"></div>
        <div class="bg-glow"></div>

        <div class="main-stage">
            <div class="welcome-eyebrow">
                <span class="live-dot"></span>
                Government Services Portal
            </div>

            <div class="right-visual">
                <div class="orbit-ring ring-outer"></div>
                <div class="orbit-ring ring-mid"></div>
                <div class="orbit-dot"></div>
                <div class="orbit-dot-2"></div>
                <div class="center-icon">
                    <!-- Building / government icon -->
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 9.5L12 4l9 5.5v9a1 1 0 01-1 1H4a1 1 0 01-1-1v-9z"/>
                        <path d="M9 19V12h6v7" fill="rgba(13,110,253,0.4)"/>
                    </svg>
                </div>
            </div>

            <div class="welcome-heading">Welcome.<br>How can we help you today?</div>

            <div class="welcome-sub">
                Find the service or office you need. Browse our directory or tap the button below to get started.
            </div>

            <a href="kiosk.php" class="cta-btn">
                <span class="btn-pulse"></span>
                <span>Browse Directory</span>
                <span class="btn-arrow">&#8594;</span>
            </a>

            <div class="service-pills">
                <span class="pill">&#128203; Permits &amp; Licenses</span>
                <span class="pill">&#127963; Civil Registry</span>
                <span class="pill">&#128188; Business Services</span>
                <span class="pill">&#128222; Contact an Office</span>
            </div>
        </div>

        <!-- Scrolling notice ticker -->
        <div class="ticker-bar">
            <div class="ticker-label">Notice</div>
            <div class="ticker-track">
                <span class="ticker-text">
                    Office hours: Monday &ndash; Friday, 8:00 AM &ndash; 5:00 PM
                    <span class="ticker-sep">&#9670;</span>
                    Please have a valid government-issued ID ready when transacting
                    <span class="ticker-sep">&#9670;</span>
                    For assistance, approach the nearest frontline staff
                    <span class="ticker-sep">&#9670;</span>
                    Online services available at our official website
                    <span class="ticker-sep">&#9670;</span>
                    Maaasahang serbisyo para sa bawat Pilipino
                </span>
            </div>
        </div>
    </div>

    <script>
        function toggleLoginModal(show) {
            document.getElementById('loginModal').classList.toggle('active', show);
        }
        // Close modal with Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') toggleLoginModal(false);
        });
    </script>

</body>
</html>