<?php
// Include database connection
require_once 'db_connect.php';

// Fetch all active offices
$result = $conn->query("SELECT * FROM offices WHERE status = 'active' ORDER BY office_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Municipal Office Directory</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Bebas+Neue&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <script src="pdfjs/pdf.js"></script>
    <style>
        :root {
            --white:      #ffffff;
            --off-white:  #f4f8fb;
            --pale:       #e8f3fb;
            --blue-deep:  #0353a4;
            --blue-mid:   #1a7abf;
            --blue-light: #d0eaf8;
            --teal:       #0d9e8c;
            --coral:      #f05a2a;
            --sun:        #f5a623;
            --jade:       #2ecc8a;
            --sky:        #48b4e0;
            --rose:       #e8526a;
            --text:       #1a2e3a;
            --text-mid:   #3d5a6e;
            --text-soft:  #7a99ad;
            --border:     #cfe4f0;
            --shadow:     0 4px 18px rgba(3,83,164,0.10);
            --shadow-lg:  0 8px 32px rgba(3,83,164,0.15);
        }

        * {
            margin: 0; padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
            user-select: none;
        }

        html, body {
            width: 100%; height: 100%;
            background: linear-gradient(135deg, #b8d4e8 0%, #0d6efd 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .kiosk-root {
            width: 100vw;
            height: 100vh;
            background: var(--off-white);
            font-family: 'Nunito', sans-serif;
            overflow: hidden;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        /* ═══ HEADER ═══ */
        .kiosk-header {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            box-shadow: 0 2px 16px rgba(3,83,164,0.08);
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
            z-index: 10;
        }

        .kiosk-header::after {
            content: '';
            position: absolute;
            bottom: -28px; right: -40px;
            width: 220px; height: 120px;
            background: var(--blue-light);
            border-radius: 60% 40% 40% 60%;
            opacity: 0.5;
            pointer-events: none;
        }

        .flag-strip { display: flex; height: 7px; }
        .flag-strip span { flex: 1; }
        .flag-strip span:nth-child(1) { background: #0038a8; }
        .flag-strip span:nth-child(2) { background: #ce1126; }
        .flag-strip span:nth-child(3) { background: #fcd116; }

        .header-inner {
            display: flex;
            align-items: center;
            gap: clamp(20px, 1.6vw, 34px);
            padding: clamp(16px, 1.6vh, 30px) clamp(28px, 2.6vw, 56px);
        }

        .seal-ring {
            width: clamp(64px, 5.4vw, 118px); height: clamp(64px, 5.4vw, 118px);
            border-radius: 50%;
            background: linear-gradient(135deg, var(--blue-deep) 0%, var(--blue-mid) 100%);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 16px rgba(3,83,164,0.30);
            border: 3px solid var(--white);
            outline: 3px solid var(--blue-light);
        }

        .header-text { flex: 1; }
        .header-lgu {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(28px, 2.3vw, 50px);
            color: var(--blue-deep);
            letter-spacing: 0.06em;
            line-height: 1;
            margin-bottom: 6px;
        }
        .header-charter {
            font-size: clamp(12px, 1vw, 20px);
            font-weight: 700;
            color: var(--teal);
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        .header-datetime { text-align: right; flex-shrink: 0; }
        .header-time {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(32px, 2.6vw, 56px);
            color: var(--blue-deep);
            letter-spacing: 0.05em;
            line-height: 1;
        }
        .header-date {
            font-size: clamp(11px, 0.9vw, 18px);
            font-weight: 700;
            color: var(--text-soft);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-top: 4px;
        }

        /* ═══ BODY ═══ */
        .kiosk-body {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding: clamp(18px, 2vh, 36px) clamp(24px, 2.6vw, 56px) clamp(10px, 1.4vh, 24px);
            background:
                radial-gradient(ellipse at 95% 5%,  rgba(13,158,140,0.08) 0%, transparent 45%),
                radial-gradient(ellipse at 5%  95%, rgba(3,83,164,0.07)   0%, transparent 45%),
                var(--off-white);
        }
        .kiosk-body::-webkit-scrollbar { width: clamp(6px, 0.5vw, 10px); }
        .kiosk-body::-webkit-scrollbar-track { background: var(--pale); }
        .kiosk-body::-webkit-scrollbar-thumb { background: var(--blue-light); border-radius: 3px; }

        .section-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: clamp(11px, 0.95vw, 18px);
            font-weight: 800;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--blue-deep);
            margin-bottom: clamp(14px, 1.6vh, 26px);
        }
        .section-label::before {
            content: '';
            width: 4px; height: clamp(16px, 1.2vw, 22px);
            background: linear-gradient(180deg, var(--teal), var(--sky));
            border-radius: 2px;
        }
        .section-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, var(--border), transparent);
        }

        /* ═══ GRID ═══ */
        .offices-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(clamp(360px, 21vw, 480px), 1fr));
            gap: clamp(14px, 1.4vw, 26px);
            margin-bottom: clamp(16px, 1.8vh, 30px);
        }

        /* ═══ CARDS ═══ */
        .office-card {
            background: var(--white);
            border: 1.5px solid var(--border);
            border-radius: clamp(14px, 1vw, 20px);
            padding: 0;
            display: flex;
            flex-direction: column;
            cursor: pointer;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s;
            animation: cardIn 0.4s ease both;
        }
        @keyframes cardIn {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .office-card:nth-child(1)  { animation-delay: 0.04s; }
        .office-card:nth-child(2)  { animation-delay: 0.08s; }
        .office-card:nth-child(3)  { animation-delay: 0.12s; }
        .office-card:nth-child(4)  { animation-delay: 0.16s; }
        .office-card:nth-child(5)  { animation-delay: 0.20s; }
        .office-card:nth-child(6)  { animation-delay: 0.24s; }
        .office-card:nth-child(7)  { animation-delay: 0.28s; }
        .office-card:nth-child(8)  { animation-delay: 0.32s; }
        .office-card:nth-child(n+9){ animation-delay: 0.36s; }

        .office-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .card-top { height: clamp(6px, 0.5vw, 10px); width: 100%; flex-shrink: 0; }
        .office-card.c-blue   .card-top { background: linear-gradient(90deg, var(--blue-deep), var(--sky)); }
        .office-card.c-teal   .card-top { background: linear-gradient(90deg, var(--teal), #44dfc5); }
        .office-card.c-coral  .card-top { background: linear-gradient(90deg, var(--coral), #f5a623); }
        .office-card.c-sun    .card-top { background: linear-gradient(90deg, var(--sun), #ffe066); }
        .office-card.c-jade   .card-top { background: linear-gradient(90deg, var(--jade), #2eacc5); }
        .office-card.c-rose   .card-top { background: linear-gradient(90deg, var(--rose), #f0a070); }
        .office-card.c-sky    .card-top { background: linear-gradient(90deg, var(--sky), #5be0c8); }
        .office-card.c-deep   .card-top { background: linear-gradient(90deg, #1a3a6e, var(--blue-mid)); }

        .card-body { padding: clamp(14px, 1.3vw, 26px) clamp(14px, 1.3vw, 26px) clamp(12px, 1.1vw, 22px); display: flex; flex-direction: column; flex: 1; }

        .office-name {
            font-size: clamp(16px, 1.35vw, 26px);
            font-weight: 800;
            color: var(--text);
            line-height: 1.3;
            margin-bottom: clamp(9px, 0.9vw, 16px);
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .office-detail {
            font-size: clamp(13px, 1.05vw, 19px);
            color: var(--text-mid);
            font-weight: 600;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: clamp(5px, 0.6vw, 10px);
            line-height: 1.35;
        }
        .office-detail i { font-size: clamp(15px, 1.2vw, 22px); color: var(--blue-mid); flex-shrink: 0; margin-top: 1px; }

        .pdf-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            background: var(--blue-deep);
            color: #fff;
            border-radius: 10px;
            font-size: clamp(13px, 1.1vw, 20px);
            font-weight: 800;
            letter-spacing: 0.04em;
            text-decoration: none;
            padding: clamp(12px, 1.2vh, 20px) clamp(12px, 1.2vw, 20px);
            transition: background 0.18s, transform 0.15s;
            margin-top: clamp(10px, 1vw, 18px);
            border: none;
            cursor: pointer;
            width: 100%;
        }
        .pdf-button:hover { background: var(--blue-mid); transform: translateY(-1px); }
        .pdf-button i { font-size: clamp(16px, 1.3vw, 24px); }

        .no-pdf {
            margin-top: clamp(10px, 1vw, 18px);
            font-size: clamp(11px, 0.9vw, 16px);
            color: var(--text-soft);
            font-style: italic;
            text-align: center;
            padding-top: clamp(6px, 0.6vw, 12px);
            border-top: 1px dashed var(--border);
        }

        /* ═══ FOOTER ═══ */
        .kiosk-footer {
            flex-shrink: 0;
            height: clamp(42px, 4vh, 68px);
            background: var(--blue-deep);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: clamp(10px, 1vw, 18px);
            position: relative;
            overflow: hidden;
            z-index: 10;
        }
        .kiosk-footer::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg,
                transparent 0%, rgba(255,255,255,0.05) 30%,
                rgba(255,255,255,0.08) 50%, rgba(255,255,255,0.05) 70%,
                transparent 100%);
        }
        .footer-dot {
            width: clamp(7px, 0.55vw, 11px); height: clamp(7px, 0.55vw, 11px);
            border-radius: 50%;
            background: var(--sun);
            animation: pulse 2s infinite;
            flex-shrink: 0;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: 0.4; transform: scale(0.8); }
        }
        .footer-text {
            font-size: clamp(12px, 1vw, 18px);
            color: rgba(255,255,255,0.82);
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }
        .footer-divider { width: 1px; height: clamp(16px, 1.4vw, 24px); background: rgba(255,255,255,0.2); }

        /* ═══ EMPTY STATE ═══ */
        .empty-state { text-align: center; padding: clamp(60px, 8vh, 140px) 20px; color: var(--text-soft); }
        .empty-state i { font-size: clamp(54px, 5vw, 100px); color: var(--blue-light); margin-bottom: clamp(16px, 1.6vh, 30px); }
        .empty-state p { font-size: clamp(15px, 1.3vw, 26px); font-weight: 600; }

        /* ═══════════════════════════════════════════════
           PDF VIEWER OVERLAY
        ════════════════════════════════════════════════ */
        .pdf-overlay {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            background: rgba(3, 22, 50, 0.82);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.28s ease;
        }
        .pdf-overlay.open {
            opacity: 1;
            pointer-events: all;
        }

        /* Viewer panel slides up from below */
        .pdf-panel {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -46%) scale(0.97);
            width: 94vw;
            height: 92vh;
            background: var(--white);
            border-radius: clamp(20px, 1.4vw, 28px);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 24px 80px rgba(0,0,0,0.45);
            transition: transform 0.3s cubic-bezier(0.34,1.26,0.64,1), opacity 0.28s ease;
            opacity: 0;
        }
        .pdf-overlay.open .pdf-panel {
            transform: translate(-50%, -50%) scale(1);
            opacity: 1;
        }

        /* Viewer toolbar */
        .pdf-toolbar {
            display: flex;
            align-items: center;
            gap: clamp(12px, 1vw, 20px);
            padding: 0 clamp(20px, 1.6vw, 34px);
            height: clamp(58px, 5.2vh, 96px);
            background: var(--blue-deep);
            flex-shrink: 0;
        }

        .pdf-toolbar-icon {
            width: clamp(36px, 2.8vw, 56px); height: clamp(36px, 2.8vw, 56px);
            border-radius: 10px;
            background: rgba(255,255,255,0.15);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .pdf-toolbar-icon i { font-size: clamp(20px, 1.5vw, 30px); color: #fff; }

        .pdf-toolbar-title {
            flex: 1;
            font-size: clamp(14px, 1.2vw, 24px);
            font-weight: 800;
            color: #fff;
            letter-spacing: 0.04em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pdf-toolbar-sub {
            font-size: clamp(11px, 0.9vw, 16px);
            font-weight: 600;
            color: rgba(255,255,255,0.6);
            letter-spacing: 0.12em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .pdf-toolbar-actions { display: flex; align-items: center; gap: clamp(8px, 0.7vw, 14px); margin-left: auto; }

        .toolbar-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: clamp(8px, 0.8vh, 14px) clamp(14px, 1.2vw, 22px);
            border-radius: 10px;
            font-size: clamp(12px, 1vw, 18px);
            font-weight: 800;
            letter-spacing: 0.04em;
            border: none;
            cursor: pointer;
            transition: all 0.18s;
            text-decoration: none;
        }
        .toolbar-btn i { font-size: clamp(16px, 1.3vw, 22px); }

        .btn-close {
            background: #e8526a;
            color: #fff;
            min-width: 60px;
            min-height: 60px;
            padding: clamp(12px, 1vh, 18px) clamp(20px, 1.6vw, 30px);
            font-size: clamp(14px, 1.15vw, 20px);
            font-weight: 800;
            box-shadow: 0 4px 12px rgba(232, 82, 106, 0.4);
        }
        .btn-close:hover { 
            background: #c73d56; 
            transform: scale(1.06); 
            box-shadow: 0 6px 16px rgba(199, 61, 86, 0.5);
        }
        .btn-close i { font-size: clamp(18px, 1.4vw, 24px); }

        /* iframe area */
        .pdf-viewer-area {
            flex: 1;
            position: relative;
            background: #525659;
        }
        .pdf-viewer-area iframe {
            width: 100%;
            height: 100%;
            border: none;
            display: block;
        }

        /* Loading state inside viewer */
        .pdf-loading {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 20px;
            background: #525659;
            color: rgba(255,255,255,0.75);
            font-size: clamp(14px, 1.1vw, 22px);
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            pointer-events: none;
            transition: opacity 0.3s;
        }
        .pdf-loading.hidden { opacity: 0; }

        .loading-spinner {
            width: clamp(44px, 3.4vw, 68px); height: clamp(44px, 3.4vw, 68px);
            border: 4px solid rgba(255,255,255,0.15);
            border-top-color: #f5a623;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Office name badge in toolbar */
        .pdf-office-badge {
            display: flex;
            flex-direction: column;
        }

        /* Page counter pill */
        .pdf-page-info {
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: clamp(5px, 0.6vh, 10px) clamp(14px, 1.1vw, 20px);
            font-size: clamp(12px, 1vw, 18px);
            font-weight: 700;
            color: rgba(255,255,255,0.85);
            letter-spacing: 0.06em;
            white-space: nowrap;
            min-width: clamp(80px, 6.5vw, 120px);
            text-align: center;
        }

        .pdf-nav-btn {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            width: clamp(44px, 3vw, 56px);
            height: clamp(44px, 3vw, 56px);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.18s;
        }
        .pdf-nav-btn:hover:not(:disabled) {
            background: rgba(255,255,255,0.25);
            transform: scale(1.05);
        }
        .pdf-nav-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        .pdf-nav-btn i { font-size: clamp(18px, 1.4vw, 24px); }

        /* Canvas container for PDF.js */
        .pdf-canvas-container {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: auto;
            background: #525659;
            touch-action: pan-x pan-y;
        }
        .pdf-canvas-container canvas {
            max-width: 100%;
            max-height: 100%;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            transition: transform 0.1s ease-out;
        }
    </style>
</head>
<body>

<div class="kiosk-root" role="main" aria-label="Government Office Directory Kiosk">

    <!-- Header -->
    <div class="kiosk-header">
        <div class="flag-strip"><span></span><span></span><span></span></div>
        <div class="header-inner">
            <div class="seal-ring">
                <img src="img/trans_logo.png" alt="LGU Seal" style="width: 100%; height: 100%; object-fit: contain; border-radius: 50%;">
            </div>
            <div class="header-text">
                <div class="header-lgu">Municipal Government of Pilar</div>
                <div class="header-charter">Citizen's Charter Directory</div>
            </div>
            <div class="header-datetime">
                <div class="header-time" id="clock">--:--</div>
                <div class="header-date" id="dateline">Loading...</div>
            </div>
        </div>
    </div>

    <!-- Body -->
    <div class="kiosk-body">
        <p class="section-label">Available Offices</p>

        <?php if ($result->num_rows > 0): ?>
            <div class="offices-grid">
                <?php
                $colors = ['c-blue','c-teal','c-coral','c-sun','c-jade','c-rose','c-sky','c-deep'];
                $ci = 0;
                while ($row = $result->fetch_assoc()):
                    $c = $colors[$ci % count($colors)];
                    $ci++;
                    $hasPdf = !empty($row['pdf_file']);
                ?>
                <div class="office-card <?= $c ?>" role="button" tabindex="0"
                     <?php if ($hasPdf): ?>
                     data-pdf="<?= htmlspecialchars($row['pdf_file']) ?>"
                     data-office="<?= htmlspecialchars($row['office_name']) ?>"
                     onclick="openPdf(this)"
                     <?php endif; ?>>
                    <div class="card-top"></div>
                    <div class="card-body">
                        <p class="office-name"><?= htmlspecialchars($row['office_name']) ?></p>
                        <?php if (!empty($row['location'])): ?>
                        <div class="office-detail">
                            <i class="ti ti-map-pin"></i>
                            <span><?= htmlspecialchars($row['location']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($row['phone'])): ?>
                        <div class="office-detail">
                            <i class="ti ti-phone"></i>
                            <span><?= htmlspecialchars($row['phone']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($row['availability_time'])): ?>
                        <div class="office-detail">
                            <i class="ti ti-clock"></i>
                            <span><?= htmlspecialchars($row['availability_time']) ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if ($hasPdf): ?>
                            <button class="pdf-button" onclick="event.stopPropagation(); openPdf(this.closest('.office-card'))">
                                <i class="ti ti-file-type-pdf"></i>
                                View Document
                            </button>
                        <?php else: ?>
                            <p class="no-pdf">No document available</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="ti ti-building-off"></i>
                <p>No offices available at this time.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="kiosk-footer">
        <div class="footer-dot"></div>
        <span class="footer-text">Tap an office card to view its document</span>
        <div class="footer-divider"></div>
        <span class="footer-text">Serving the public with transparency</span>
        <div class="footer-dot" style="animation-delay:1s;"></div>
    </div>

</div><!-- /.kiosk-root -->


<!-- ═══════════════════════════════════════════════════
     PDF VIEWER OVERLAY
════════════════════════════════════════════════════ -->
<div class="pdf-overlay" id="pdfOverlay" role="dialog" aria-modal="true" aria-label="Document Viewer">
    <div class="pdf-panel" id="pdfPanel">

        <!-- Canvas viewer for PDF.js -->
        <div class="pdf-viewer-area">
            <div class="pdf-loading" id="pdfLoading">
                <div class="loading-spinner"></div>
                <span>Loading document&hellip;</span>
            </div>
            <div class="pdf-canvas-container" id="pdfCanvasContainer">
                <canvas id="pdfCanvas"></canvas>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="pdf-toolbar">
            <div class="pdf-toolbar-icon">
                <i class="ti ti-file-type-pdf"></i>
            </div>
            <div class="pdf-office-badge">
                <div class="pdf-toolbar-title" id="pdfOfficeName">Document</div>
                <div class="pdf-toolbar-sub">Citizen's Charter</div>
            </div>
            <div class="pdf-toolbar-actions">
                <button class="pdf-nav-btn" id="btnPrev" onclick="changePage(-1)" title="Previous Page">
                    <i class="ti ti-chevron-left"></i>
                </button>
                <span class="pdf-page-info" id="pdfPageInfo">-- / --</span>
                <button class="pdf-nav-btn" id="btnNext" onclick="changePage(1)" title="Next Page">
                    <i class="ti ti-chevron-right"></i>
                </button>
                <button class="pdf-nav-btn" id="btnZoomOut" onclick="zoomOut()" title="Zoom Out">
                    <i class="ti ti-zoom-out"></i>
                </button>
                <button class="pdf-nav-btn" id="btnZoomIn" onclick="zoomIn()" title="Zoom In">
                    <i class="ti ti-zoom-in"></i>
                </button>
                <button class="toolbar-btn btn-close" onclick="closePdf()">
                    <i class="ti ti-x"></i>
                    Close
                </button>
            </div>
        </div>

    </div>
</div><!-- /.pdf-overlay -->


<script>
    /* ── Clock ─────────────────────────────────────────────── */
    function updateClock() {
        const now = new Date();
        const h = now.getHours(), m = now.getMinutes();
        const ampm = h >= 12 ? 'PM' : 'AM';
        const hh = h % 12 || 12;
        document.getElementById('clock').textContent =
            String(hh).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ' ' + ampm;
        const days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
        const months = ['January','February','March','April','May','June',
                        'July','August','September','October','November','December'];
        document.getElementById('dateline').textContent =
            days[now.getDay()] + ', ' + months[now.getMonth()] + ' ' +
            now.getDate() + ', ' + now.getFullYear();
    }
    updateClock();
    setInterval(updateClock, 1000);

    /* ── PDF.js Viewer ─────────────────────────────────────────── */
    // Set up PDF.js worker
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'pdfjs/pdf.worker.js';

    const overlay   = document.getElementById('pdfOverlay');
    const loading   = document.getElementById('pdfLoading');
    const nameEl    = document.getElementById('pdfOfficeName');
    const canvas    = document.getElementById('pdfCanvas');
    const ctx       = canvas.getContext('2d');
    const pageInfo  = document.getElementById('pdfPageInfo');
    const btnPrev   = document.getElementById('btnPrev');
    const btnNext   = document.getElementById('btnNext');

    let pdfDoc = null;
    let pageNum = 1;
    let pageRendering = false;
    let pageNumPending = null;
    let scale = 1.0;
    let currentPdfSrc = null;

    function renderPage(num) {
        pageRendering = true;
        
        // Fetch page
        pdfDoc.getPage(num).then(function(page) {
            const viewport = page.getViewport({scale: scale});
            canvas.height = viewport.height;
            canvas.width = viewport.width;

            const renderContext = {
                canvasContext: ctx,
                viewport: viewport
            };
            
            const renderTask = page.render(renderContext);

            // Wait for render to finish
            renderTask.promise.then(function() {
                pageRendering = false;
                
                if (pageNumPending !== null) {
                    renderPage(pageNumPending);
                    pageNumPending = null;
                }
            });
        });

        // Update page counter
        pageInfo.textContent = num + ' / ' + pdfDoc.numPages;
        
        // Update button states
        btnPrev.disabled = num <= 1;
        btnNext.disabled = num >= pdfDoc.numPages;
    }

    function queueRenderPage(num) {
        if (pageRendering) {
            pageNumPending = num;
        } else {
            renderPage(num);
        }
    }

    function changePage(offset) {
        if (!pdfDoc) return;
        const newPage = pageNum + offset;
        if (newPage >= 1 && newPage <= pdfDoc.numPages) {
            pageNum = newPage;
            queueRenderPage(pageNum);
            resetInactivityTimer();
        }
    }

    function zoomIn() {
        if (!pdfDoc) return;
        scale = Math.min(4.0, scale + 0.25);
        queueRenderPage(pageNum);
        resetInactivityTimer();
    }

    function zoomOut() {
        if (!pdfDoc) return;
        scale = Math.max(0.5, scale - 0.25);
        queueRenderPage(pageNum);
        resetInactivityTimer();
    }

    function openPdf(card) {
        const pdfSrc = card.dataset.pdf;
        const office = card.dataset.office || 'Document';
        if (!pdfSrc) return;

        // Reset state
        loading.classList.remove('hidden');
        nameEl.textContent = office;
        currentPdfSrc = pdfSrc;
        pageNum = 1;
        scale = 1.0;

        // Open overlay
        overlay.classList.add('open');
        document.body.style.overflow = 'hidden';

        // Load PDF
        const loadingTask = pdfjsLib.getDocument(pdfSrc);
        loadingTask.promise.then(function(pdfDoc_) {
            pdfDoc = pdfDoc_;
            pageInfo.textContent = '-- / ' + pdfDoc.numPages;
            renderPage(pageNum);
            loading.classList.add('hidden');
        }, function(reason) {
            console.error('Error loading PDF:', reason);
            loading.innerHTML = '<span>Error loading document</span>';
        });

        resetInactivityTimer();
    }

    function closePdf() {
        overlay.classList.remove('open');
        document.body.style.overflow = '';
        
        // Clean up
        if (pdfDoc) {
            pdfDoc.destroy();
            pdfDoc = null;
        }
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        pageInfo.textContent = '-- / --';
        btnPrev.disabled = true;
        btnNext.disabled = true;
        scale = 1.0;
        canvas.style.transform = 'scale(1)';
        
        resetInactivityTimer();
    }

    /* ── Pinch-to-Zoom ─────────────────────────────────────────── */
    const canvasContainer = document.getElementById('pdfCanvasContainer');
    let initialPinchDistance = null;
    let initialScale = 1.0;

    canvasContainer.addEventListener('touchstart', function(e) {
        if (e.touches.length === 2) {
            initialPinchDistance = getPinchDistance(e.touches);
            initialScale = scale;
            e.preventDefault();
        }
    }, { passive: false });

    canvasContainer.addEventListener('touchmove', function(e) {
        if (e.touches.length === 2 && initialPinchDistance !== null) {
            const currentDistance = getPinchDistance(e.touches);
            const scaleChange = currentDistance / initialPinchDistance;
            
            // Limit zoom range (0.5x to 4x)
            scale = Math.max(0.5, Math.min(4.0, initialScale * scaleChange));
            
            canvas.style.transform = 'scale(' + scale + ')';
            e.preventDefault();
        }
    }, { passive: false });

    canvasContainer.addEventListener('touchend', function(e) {
        if (e.touches.length < 2) {
            initialPinchDistance = null;
            // Re-render page at new scale for better quality
            if (pdfDoc && scale !== 1.0) {
                queueRenderPage(pageNum);
            }
        }
    });

    function getPinchDistance(touches) {
        return Math.hypot(
            touches[0].clientX - touches[1].clientX,
            touches[0].clientY - touches[1].clientY
        );
    }

    // Mouse wheel zoom for desktop
    canvasContainer.addEventListener('wheel', function(e) {
        if (e.ctrlKey || e.metaKey) {
            e.preventDefault();
            const delta = e.deltaY > 0 ? 0.9 : 1.1;
            scale = Math.max(0.5, Math.min(4.0, scale * delta));
            canvas.style.transform = 'scale(' + scale + ')';
            
            // Re-render at new scale after a short delay
            clearTimeout(window.zoomRenderTimeout);
            window.zoomRenderTimeout = setTimeout(() => {
                if (pdfDoc) queueRenderPage(pageNum);
            }, 200);
        }
    }, { passive: false });

    // Close on backdrop click (outside the panel)
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) closePdf();
    });

    // Close with Escape key (accessibility / staff use)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closePdf();
    });

    /* ── Inactivity Timer ───────────────────────────────────── */
    let inactivityTimer;
    const inactivityLimit = 5 * 60 * 1000;

    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(() => {
            closePdf();
            window.location.href = 'index.php';
        }, inactivityLimit);
    }

    ['mousemove','keydown','click','scroll','touchstart','touchmove'].forEach(ev => {
        document.addEventListener(ev, resetInactivityTimer);
    });

    resetInactivityTimer();
</script>
</body>
</html>