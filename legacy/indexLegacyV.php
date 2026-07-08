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

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0d6efd;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 20px 0;
        }

        /* ─── TOPBAR ─────────────────────────────────────────── */
        .topbar {
            width: 100%;
            height: 90px;
            background: #0d6efd;
            border-bottom: 3px solid #f5c518;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            position: relative;
            z-index: 20;
        }

        .topbar-left  { display: flex; align-items: center; flex: 1; min-width: 0; }
        .topbar-center { 
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding-bottom: 10px;
        }
        .topbar-right  { display: flex; align-items: center; justify-content: flex-end; flex: 1; min-width: 0; }

        .logo { height: 80px; width: auto; object-fit: contain; }

        .login-form-inline { display: flex; align-items: center; gap: 8px; }
        .form-inline { display: flex; align-items: center; gap: 6px; }

        .form-inline input {
            padding: 6px 8px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 13px;
            width: 90px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-inline input:focus {
            outline: none;
            border-color: #f5c518;
            box-shadow: 0 0 0 3px rgba(245, 197, 24, 0.2);
        }
        .form-inline input::placeholder { color: #999; font-size: 13px; }

        .btn-login {
            padding: 6px 16px;
            background: #f5c518;
            color: #0d6efd;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-login:hover { background: #e6a800; transform: translateY(-1px); box-shadow: 0 4px 8px rgba(245,197,24,0.3); }

        .btn-kiosk {
            padding: 10px 24px;
            background: #f5c518;
            color: #0d6efd;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-kiosk:hover { background: #e6a800; transform: translateY(-1px); box-shadow: 0 4px 8px rgba(245,197,24,0.3); }

        .error-inline {
            background: #fee;
            color: #c33;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            margin-right: 8px;
            white-space: nowrap;
        }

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
            0%   { transform: rotate(0deg)    translateX(90px) rotate(0deg); }
            100% { transform: rotate(360deg)  translateX(90px) rotate(-360deg); }
        }
        @keyframes counterOrbit {
            0%   { transform: rotate(0deg)    translateX(60px) rotate(0deg); }
            100% { transform: rotate(-360deg) translateX(60px) rotate(360deg); }
        }
        @keyframes rotateRing {
            0%   { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .kiosk-wrapper {
            flex: 1;
            background: #0d6efd;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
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
            width: 500px; height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(245,197,24,0.08) 0%, transparent 65%);
            right: -60px; top: -100px;
            pointer-events: none;
            z-index: 1;
        }

        .main-stage {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 50px 80px;
            gap: 40px;
            position: relative;
            z-index: 2;
        }

        .left-content {
            flex: 1;
            animation: fadeInUp 0.8s ease both;
        }

        .welcome-eyebrow {
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #f5c518;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .live-dot {
            width: 8px; height: 8px;
            background: #f5c518;
            border-radius: 50%;
            animation: blink-dot 1.4s ease-in-out infinite;
            flex-shrink: 0;
        }

        .welcome-heading {
            font-size: 48px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.12;
            margin-bottom: 14px;
        }

        .welcome-sub {
            font-size: 17px;
            color: rgba(255,255,255,0.72);
            margin-bottom: 34px;
            line-height: 1.6;
            max-width: 420px;
        }

        .cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #f5c518;
            color: #0d6efd;
            font-size: 16px;
            font-weight: 700;
            padding: 16px 32px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            position: relative;
        }
        .cta-btn:hover { background: #e6a800; transform: scale(1.03); }

        .btn-pulse {
            position: absolute;
            inset: 0;
            border-radius: 8px;
            border: 2px solid #f5c518;
            animation: pulse-ring 2s ease-out infinite;
        }

        .btn-arrow { font-size: 20px; line-height: 1; }

        .service-pills {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        .pill {
            background: rgba(255,255,255,0.12);
            color: rgba(255,255,255,0.85);
            font-size: 13px;
            font-weight: 500;
            padding: 7px 16px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.2);
            letter-spacing: 0.3px;
            animation: fadeInUp 0.7s ease both;
        }
        .pill:nth-child(1) { animation-delay: 0.4s; }
        .pill:nth-child(2) { animation-delay: 0.55s; }
        .pill:nth-child(3) { animation-delay: 0.7s; }
        .pill:nth-child(4) { animation-delay: 0.85s; }

        /* Orbit visual */
        .right-visual {
            width: 260px; height: 260px;
            position: relative;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeInUp 0.8s 0.2s ease both;
        }

        .orbit-ring {
            position: absolute;
            border-radius: 50%;
            border: 1px dashed rgba(245,197,24,0.3);
        }
        .ring-outer { width: 240px; height: 240px; animation: rotateRing 18s linear infinite; }
        .ring-mid   { width: 160px; height: 160px; animation: rotateRing 12s linear infinite reverse; }

        .orbit-dot {
            position: absolute;
            width: 12px; height: 12px;
            background: #f5c518;
            border-radius: 50%;
            top: 50%; left: 50%;
            margin: -6px 0 0 -6px;
            animation: orbit 6s linear infinite;
        }
        .orbit-dot-2 {
            position: absolute;
            width: 8px; height: 8px;
            background: rgba(255,255,255,0.7);
            border-radius: 50%;
            top: 50%; left: 50%;
            margin: -4px 0 0 -4px;
            animation: counterOrbit 4s linear infinite;
        }

        .center-icon {
            width: 90px; height: 90px;
            background: rgba(245,197,24,0.15);
            border: 2px solid rgba(245,197,24,0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: float 3s ease-in-out infinite;
            z-index: 3;
        }
        .center-icon svg { width: 44px; height: 44px; fill: #f5c518; }

        /* Ticker */
        .ticker-bar {
            background: #f5c518;
            height: 44px;
            display: flex;
            align-items: center;
            overflow: hidden;
            position: relative;
            z-index: 2;
            flex-shrink: 0;
        }

        .ticker-label {
            background: #0a58ca;
            color: #f5c518;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 0 18px;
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
            color: #0d3480;
            font-size: 13px;
            font-weight: 600;
            animation: ticker 24s linear infinite;
            padding-left: 40px;
        }

        .ticker-sep { color: #0d6efd; margin: 0 22px; font-size: 16px; }

        /* ─── RESPONSIVE ─────────────────────────────────────── */
        @media (max-width: 900px) {
            .topbar {
                height: auto;
                padding: 12px 15px;
                gap: 10px;
            }
            .topbar-left,
            .topbar-center,
            .topbar-right { flex: 0 0 auto; }

            .form-inline input {
                width: 80px;
                padding: 5px 8px;
                font-size: 12px;
            }
            .btn-login {
                padding: 6px 14px;
                font-size: 13px;
            }
            .btn-kiosk {
                padding: 8px 16px;
                font-size: 13px;
            }
            .logo { height: 60px; }
            .error-inline {
                font-size: 11px;
                padding: 4px 8px;
                margin-right: 6px;
            }

            .main-stage {
                flex-direction: column;
                padding: 40px 24px;
                text-align: center;
            }
            .welcome-eyebrow { justify-content: center; }
            .welcome-sub { max-width: 100%; }
            .service-pills { justify-content: center; }
            .right-visual { width: 200px; height: 200px; }
            .ring-outer { width: 190px; height: 190px; }
            .ring-mid   { width: 130px; height: 130px; }
            .welcome-heading { font-size: 34px; }
        }

        @media (max-width: 600px) {
            .topbar {
                padding: 10px 12px;
                gap: 8px;
            }
            .form-inline input {
                width: 85px;
                padding: 5px 8px;
                font-size: 12px;
            }
            .btn-login {
                padding: 5px 12px;
                font-size: 12px;
            }
            .btn-kiosk {
                padding: 6px 12px;
                font-size: 12px;
            }
            .logo { height: 50px; }
        }
    </style>
</head>
<body>

    <!-- ── TOPBAR ─────────────────────────────────────────────── -->
    <div class="topbar">
        <div class="topbar-left">
            <?php if ($error): ?>
                <div class="error-inline"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" action="" class="login-form-inline">
                <div class="form-inline">
                    <input type="text" id="username" name="username" placeholder="Username" required>
                    <input type="password" id="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>

        <div class="topbar-center">
            <img src="img/trans_logo.png" alt="KeeoX Logo" class="logo">
        </div>

        <div class="topbar-right">
            <a href="kiosk.php" class="btn-kiosk">View Kiosk Directory</a>
        </div>
    </div>

    <!-- ── KIOSK ANIMATION AREA ──────────────────────────────── -->
    <div class="kiosk-wrapper">
        <div class="scan-overlay"></div>
        <div class="bg-grid"></div>
        <div class="bg-glow"></div>

        <div class="main-stage">
            <!-- Left: headline + CTA -->
            <div class="left-content">
                <div class="welcome-eyebrow">
                    <span class="live-dot"></span>
                    Government Services Portal
                </div>
                <div class="welcome-heading">Welcome.<br>How can we<br>help you today?</div>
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

            <!-- Right: orbit animation -->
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

</body>
</html>