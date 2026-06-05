<?php
require_once 'config.php';
$user = require_login('login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DrivingAssist – Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>

  <style>
    :root {
      --gold: #c9a227;
      --bg: #080808; --bg2: #0f0f0f; --bg3: #161616; --bg4: #1e1e1e;
      --border: #2a2a2a; --text: #f0ece4; --muted: #888; --muted2: #555;
      --danger: #e05252; --success: #4caf7d; --warn: #e09a30; --info: #4a9de0;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { background: var(--bg); color: var(--text); font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; flex-direction: column; }

    /* NAVBAR */
    .navbar {
      height: 60px; background: var(--bg2); border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 28px; flex-shrink: 0; position: sticky; top: 0; z-index: 100;
      transition: border-color 0.4s;
    }
    .navbar.danger { border-bottom-color: var(--danger); }
    .navbar.warn   { border-bottom-color: var(--warn); }
    .nav-left { display: flex; align-items: center; gap: 12px; }
    .logo-icon { width: 36px; height: 36px; background: var(--gold); border-radius: 9px; display: flex; align-items: center; justify-content: center; }
    .logo-icon svg { width: 20px; height: 20px; fill: none; stroke: #fff; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .logo-text { font-family: 'EB Garamond', serif; font-size: 20px; color: var(--text); letter-spacing: 0.01em; }
    .nav-right { display: flex; align-items: center; gap: 20px; }
    .nav-status { display: flex; align-items: center; gap: 7px; font-size: 12px; color: var(--muted); }
    .status-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--muted2); box-shadow: none; }
    .status-dot.active { background: var(--success); box-shadow: 0 0 6px var(--success); animation: pulse 2s infinite; }
    .status-dot.loading { background: var(--warn); box-shadow: 0 0 6px var(--warn); }
    @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.4} }
    .nav-profile { display: flex; align-items: center; gap: 10px; cursor: pointer; }
    .nav-avatar { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, var(--gold), #7a5f10); display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 600; color: #1a1000; border: 2px solid var(--border); }
    .nav-username { font-size: 13px; color: var(--text); font-weight: 500; }

    /* MAIN */
    .main { display: flex; flex: 1; overflow: hidden; }

    /* SIDEBAR */
    .sidebar { width: 220px; flex-shrink: 0; background: var(--bg2); border-right: 1px solid var(--border); display: flex; flex-direction: column; padding: 24px 0; gap: 4px; }
    .sidebar-section { padding: 0 16px; margin-bottom: 8px; }
    .sidebar-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--muted2); margin-bottom: 6px; padding: 0 8px; }
    .sidebar-item { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 8px; font-size: 13px; color: var(--muted); cursor: pointer; transition: all 0.15s; }
    .sidebar-item:hover { background: var(--bg3); color: var(--text); }
    .sidebar-item.active { background: rgba(201,162,39,0.12); color: var(--gold); }
    .sidebar-item svg { width: 16px; height: 16px; flex-shrink: 0; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .profile-card { margin: 0 16px 20px; padding: 16px; background: var(--bg3); border: 1px solid var(--border); border-radius: 12px; }
    .profile-avatar { width: 52px; height: 52px; border-radius: 50%; background: linear-gradient(135deg, var(--gold), #7a5f10); display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 600; color: #1a1000; margin: 0 auto 10px; border: 2px solid rgba(201,162,39,0.3); }
    .profile-name { text-align: center; font-size: 14px; font-weight: 600; color: var(--text); }

    /* CONTENT */
    .content { flex: 1; padding: 24px; overflow-y: auto; display: flex; flex-direction: column; gap: 20px; min-width: 0; }
    .content-header { display: flex; align-items: center; justify-content: space-between; }
    .content-title { font-family: 'EB Garamond', serif; font-size: 28px; color: var(--text); }
    .content-sub { font-size: 12px; color: var(--muted); margin-top: 2px; }
    .badge-live { display: flex; align-items: center; gap: 6px; background: rgba(76,175,125,0.12); border: 1px solid rgba(76,175,125,0.3); border-radius: 20px; padding: 5px 12px; font-size: 12px; color: var(--success); }
    .badge-live .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--success); animation: pulse 1.5s infinite; }

    /* CAMERA */
    .camera-wrap {
      position: relative; background: #000; border-radius: 14px;
      border: 2px solid var(--border); overflow: hidden; aspect-ratio: 16/9; width: 100%; max-height: 420px;
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    .camera-wrap.safe      { border-color: var(--success); box-shadow: 0 0 20px rgba(76,175,125,0.2); }
    .camera-wrap.attention { border-color: var(--warn);    box-shadow: 0 0 20px rgba(224,154,48,0.3); }
    .camera-wrap.danger    { border-color: var(--danger);  box-shadow: 0 0 30px rgba(224,82,82,0.4); animation: dangerPulse 0.5s infinite; }
    @keyframes dangerPulse { 0%,100%{box-shadow:0 0 30px rgba(224,82,82,0.4)} 50%{box-shadow:0 0 50px rgba(224,82,82,0.7)} }
    .camera-feed { width: 100%; height: 100%; object-fit: cover; display: block; }
    .no-cam { width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; background: #0a0a0a; }
    .no-cam svg { width: 48px; height: 48px; stroke: var(--muted2); fill: none; stroke-width: 1.5; }
    .no-cam p { font-size: 13px; color: var(--muted2); text-align: center; }
    .btn-startcam { padding: 9px 22px; background: var(--gold); border: none; border-radius: 8px; color: #1a1000; font-size: 13px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
    .btn-startcam:hover { background: #d6ae30; }
    .btn-startcam:disabled { background: #665411; cursor: not-allowed; }

    /* cam overlay */
    .cam-corner { position: absolute; width: 18px; height: 18px; border-color: var(--gold); border-style: solid; opacity: 0.7; }
    .cam-corner.tl { top:10px; left:10px;   border-width:2px 0 0 2px; }
    .cam-corner.tr { top:10px; right:10px;  border-width:2px 2px 0 0; }
    .cam-corner.bl { bottom:10px; left:10px;  border-width:0 0 2px 2px; }
    .cam-corner.br { bottom:10px; right:10px; border-width:0 2px 2px 0; }
    .scanline { position: absolute; left:0; right:0; height:2px; background: linear-gradient(90deg, transparent, rgba(201,162,39,0.6), transparent); animation: scan 3s linear infinite; pointer-events: none; }
    @keyframes scan { 0%{top:0%} 100%{top:100%} }
    .cam-overlay-tl { position: absolute; top:14px; left:14px; font-size:11px; color:rgba(255,255,255,0.7); letter-spacing:0.05em; text-shadow:0 1px 4px #000; }
    .cam-overlay-tr { position: absolute; top:14px; right:14px; font-size:11px; color:rgba(255,255,255,0.6); text-align:right; text-shadow:0 1px 4px #000; }
    .cam-stats-bar { position: absolute; bottom:14px; left:14px; display: flex; gap: 10px; }
    .cam-stat { background: rgba(0,0,0,0.55); backdrop-filter: blur(4px); border: 1px solid rgba(255,255,255,0.1); border-radius: 5px; padding: 3px 9px; font-size: 10px; color: rgba(255,255,255,0.75); letter-spacing: 0.04em; }
    .cam-stat span { color: var(--gold); font-weight: 600; }

    /* WARNING BANNER */
    .cam-warning-banner {
      position: absolute; bottom: 0; left: 0; right: 0;
      padding: 10px 18px; font-size: 13px; font-weight: 700;
      letter-spacing: 0.06em; text-align: center;
      display: none; align-items: center; justify-content: center; gap: 8px;
    }
    .cam-warning-banner.safe      { display:flex; background: rgba(76,175,125,0.85); color:#fff; }
    .cam-warning-banner.attention { display:flex; background: rgba(224,154,48,0.9);  color:#fff; }
    .cam-warning-banner.danger    { display:flex; background: rgba(224,82,82,0.92);  color:#fff; animation: flashBanner 0.4s infinite; }
    @keyframes flashBanner { 0%,100%{opacity:1} 50%{opacity:0.7} }

    /* LOADING OVERLAY inside camera */
    .model-loading {
      position: absolute; inset: 0; background: rgba(0,0,0,0.75);
      display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px;
      z-index: 10;
    }
    .model-loading p { font-size: 13px; color: var(--gold); }
    .spinner { width: 32px; height: 32px; border: 3px solid var(--border); border-top-color: var(--gold); border-radius: 50%; animation: spin 0.8s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* CLOSE CAMERA BUTTON */
    #closeCamWrap {
      display: none;
      position: absolute;
      bottom: 52px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 20;
    }
    #closeCamBtn {
      padding: 8px 20px;
      background: rgba(0,0,0,0.65);
      backdrop-filter: blur(6px);
      border: 1px solid rgba(255,255,255,0.25);
      border-radius: 8px;
      color: rgba(255,255,255,0.85);
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 7px;
      transition: all 0.2s;
      white-space: nowrap;
      letter-spacing: 0.03em;
      font-family: 'Inter', sans-serif;
    }
    #closeCamBtn:hover {
      background: rgba(224,82,82,0.75);
      border-color: var(--danger);
      color: #fff;
    }

    /* RIGHT PANEL */
    .right-panel { width: 260px; flex-shrink: 0; background: var(--bg2); border-left: 1px solid var(--border); display: flex; flex-direction: column; overflow-y: auto; }
    .rp-section { padding: 20px 18px; border-bottom: 1px solid var(--border); }
    .rp-title { font-size: 11px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--muted2); margin-bottom: 14px; }

    /* Status big */
    .status-big {
      border-radius: 12px; padding: 16px;
      display: flex; flex-direction: column; align-items: center; gap: 6px;
      border: 1px solid; margin-bottom: 14px; transition: all 0.4s;
    }
    .status-big.idle      { background: rgba(85,85,85,0.1); border-color: var(--muted2); }
    .status-big.safe      { background: rgba(76,175,125,0.1); border-color: var(--success); }
    .status-big.attention { background: rgba(224,154,48,0.1); border-color: var(--warn); }
    .status-big.danger    { background: rgba(224,82,82,0.12); border-color: var(--danger); animation: borderPulse 0.5s infinite; }
    @keyframes borderPulse { 0%,100%{border-color:var(--danger)} 50%{border-color:rgba(224,82,82,0.3)} }
    .status-icon  { font-size: 28px; }
    .status-label { font-size: 15px; font-weight: 700; letter-spacing: 0.04em; }
    .status-sub   { font-size: 11px; color: var(--muted); }
    .status-big.idle .status-label      { color: var(--muted); }
    .status-big.safe .status-label      { color: var(--success); }
    .status-big.attention .status-label { color: var(--warn); }
    .status-big.danger .status-label    { color: var(--danger); }

    /* person count */
    .person-count-row { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: var(--bg3); border-radius: 10px; border: 1px solid var(--border); margin-bottom: 10px; }
    .pcr-label { font-size: 12px; color: var(--muted); }
    .pcr-val { font-family: 'EB Garamond', serif; font-size: 32px; color: var(--gold); line-height: 1; }

    /* distance bar */
    .dist-label { font-size: 11px; color: var(--muted2); margin-bottom: 8px; }
    .dist-bar-wrap { height: 8px; background: var(--bg4); border-radius: 4px; overflow: hidden; margin-bottom: 4px; }
    .dist-bar { height: 100%; border-radius: 4px; transition: width 0.4s ease, background 0.4s; }
    .dist-hint { font-size: 10px; color: var(--muted2); text-align: right; }

    /* Distance legend */
    .dist-legend { display: flex; gap: 8px; margin-top: 10px; }
    .dist-leg-item { display: flex; align-items: center; gap: 5px; font-size: 10px; color: var(--muted); }
    .dist-leg-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }

    /* alert log */
    .alert-item { display: flex; gap: 10px; padding: 9px 0; border-bottom: 1px solid var(--border); align-items: flex-start; }
    .alert-item:last-child { border-bottom: none; }
    .alert-dot  { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; margin-top: 4px; }
    .alert-msg  { font-size: 12px; color: var(--text); line-height: 1.4; }
    .alert-time { font-size: 10px; color: var(--muted2); margin-top: 2px; }

    ::-webkit-scrollbar { width: 4px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 2px; }
  </style>
</head>
<body>

<nav class="navbar" id="navbar">
  <div class="nav-left">
    <div class="logo-icon">
      <img src="shield.png" alt="logo" width="25" height="25"/>
    </div>
    <span class="logo-text">DrivingAssist</span>
  </div>
  <div class="nav-right">
    <div class="nav-status">
      <div class="status-dot" id="modelDot"></div>
      <span id="modelStatus">Offline</span>
    </div>
    <div class="nav-profile" onclick="window.location.href='profil.php'" title="Go to Profile">
      <div class="nav-avatar"><?= htmlspecialchars(initials($user['username'])) ?></div>
      <span class="nav-username"><?= htmlspecialchars($user['username']) ?></span>
    </div>
    <button onclick="window.location.href='logout.php'" style="padding:7px 14px;background:transparent;border:1px solid #2a2a2a;border-radius:8px;color:#888;font-size:12px;font-family:Inter,sans-serif;cursor:pointer;transition:all 0.2s;" onmouseover="this.style.borderColor='#e05252';this.style.color='#e05252'" onmouseout="this.style.borderColor='#2a2a2a';this.style.color='#888'">Logout</button>
  </div>
</nav>

<div class="main">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div style="padding: 0 16px; margin-bottom: 20px;">
      <div class="profile-card">
        <div class="profile-avatar"><?= htmlspecialchars(initials($user['username'])) ?></div>
        <div class="profile-name"><?= htmlspecialchars($user['username']) ?></div>
      </div>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-label">Menu</div>
      <div class="sidebar-item active">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
        Dashboard
      </div>
      <a href="profil.php" class="sidebar-item" style="text-decoration:none;">
        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Profile
      </a>
    </div>
  </aside>

  <!-- CENTER CONTENT -->
  <div class="content">
    <div class="content-header">
      <div>
        <div class="content-title">Live Detection</div>
      </div>
      <div class="badge-live" id="badgeLive"><div class="dot" id="liveDot" style="animation:none;background:var(--muted2);box-shadow:none;"></div> LIVE</div>
    </div>

    <div class="camera-wrap" id="cameraWrap">
      <!-- No-cam placeholder -->
      <div class="no-cam" id="noCam">
        <svg viewBox="0 0 24 24"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
        <p>Camera Is Not Active</p>
        <button class="btn-startcam" id="startBtn" onclick="startCamera()">Camera Activate</button>
      </div>

      <!-- YOLO stream dari Flask -->
      <img id="yoloStream" class="camera-feed" style="display:none;" alt="YOLO Stream"/>

      <!-- Model loading overlay (shows after camera starts) -->
      <div class="model-loading" id="modelLoadingOverlay" style="display:none;">
        <div class="spinner"></div>
        <p>Loading Detection Model...</p>
      </div>

      <!-- HUD overlay (shown after model loaded) -->
      <div id="camUI" style="display:none;">
        <div class="cam-corner tl"></div>
        <div class="cam-corner tr"></div>
        <div class="cam-corner bl"></div>
        <div class="cam-corner br"></div>
        <div class="scanline"></div>
        <div class="cam-overlay-tl" id="timeStamp">00:00:00</div>
        <div class="cam-overlay-tr" id="modelTag">YOLOv8<br><span style="color:var(--gold)">DETECTING</span></div>
        <div class="cam-stats-bar">
          <div class="cam-stat">FPS <span id="fpsVal">—</span></div>
          <div class="cam-stat">RES <span id="resVal">—</span></div>
          <div class="cam-stat">MODEL <span>YOLOv8</span></div>
        </div>

        <!-- Close Camera button — hanya muncul saat kamera aktif, posisi tengah-bawah frame di atas banner -->
        <div id="closeCamWrap">
          <button id="closeCamBtn" onclick="stopCamera()">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M23 7l-7 5 7 5V7z"/>
              <rect x="1" y="5" width="15" height="14" rx="2"/>
              <line x1="1" y1="1" x2="23" y2="23"/>
            </svg>
            Close Camera
          </button>
        </div>

        <div class="cam-warning-banner" id="warningBanner">
          <span id="bannerIcon"></span>
          <span id="bannerText"></span>
        </div>
      </div>
    </div>

    <!-- Distance guide -->
    <div>
      <div style="margin-bottom:12px;">
        <div style="font-family:'EB Garamond',serif;font-size:22px;color:var(--text);">Detection Guide</div>
      </div>
      <div style="background:var(--bg2);border:1px solid var(--border);border-radius:10px;padding:12px 16px;font-size:12px;color:var(--muted);">
        <div style="display:flex;flex-direction:column;gap:8px;">
          <div style="display:flex;align-items:center;gap:10px;"><div style="width:14px;height:14px;border:2.5px solid var(--danger);border-radius:2px;flex-shrink:0;"></div><span><b style="color:var(--danger)">Red</b> — &lt; 1m · Danger</span></div>
          <div style="display:flex;align-items:center;gap:10px;"><div style="width:14px;height:14px;border:2.5px solid var(--warn);border-radius:2px;flex-shrink:0;"></div><span><b style="color:var(--warn)">Yellow</b> — 1–2m · Need Attention</span></div>
          <div style="display:flex;align-items:center;gap:10px;"><div style="width:14px;height:14px;border:2.5px solid var(--success);border-radius:2px;flex-shrink:0;"></div><span><b style="color:var(--success)">Green</b> — &gt; 2m · Safe</span></div>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <aside class="right-panel">

    <div class="rp-section">
      <div class="rp-title">Detection Status</div>

      <div class="person-count-row">
        <div>
          <div class="pcr-label">Object Detected</div>
          <div style="font-size:10px;color:var(--muted2)">In This Frame</div>
        </div>
        <div class="pcr-val" id="personCount">0</div>
      </div>

      <!-- Distance status list: Danger → Attention → Safe -->
      <div style="display:flex;flex-direction:column;gap:8px;margin-top:14px;">

        <div id="distDanger" class="dist-status-item" style="border-radius:9px;padding:11px 14px;background:rgba(224,82,82,0.08);border:1px solid rgba(224,82,82,0.25);display:flex;align-items:center;justify-content:space-between;transition:all 0.3s;">
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:10px;height:10px;border-radius:50%;background:var(--danger);box-shadow:0 0 6px var(--danger);flex-shrink:0;"></div>
            <div>
              <div style="font-size:12px;font-weight:700;color:var(--danger);letter-spacing:0.04em;">DANGER</div>
              <div style="font-size:10px;color:var(--muted2);margin-top:1px;">&lt; 1 meter</div>
            </div>
          </div>
          <div id="distDangerVal" style="font-family:'EB Garamond',serif;font-size:22px;color:var(--danger);line-height:1;">—</div>
        </div>

        <div id="distAttention" class="dist-status-item" style="border-radius:9px;padding:11px 14px;background:rgba(224,154,48,0.08);border:1px solid rgba(224,154,48,0.2);display:flex;align-items:center;justify-content:space-between;transition:all 0.3s;">
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:10px;height:10px;border-radius:50%;background:var(--warn);box-shadow:0 0 6px var(--warn);flex-shrink:0;"></div>
            <div>
              <div style="font-size:12px;font-weight:700;color:var(--warn);letter-spacing:0.04em;">NEED ATTENTION</div>
              <div style="font-size:10px;color:var(--muted2);margin-top:1px;">1 – 2 meter</div>
            </div>
          </div>
          <div id="distAttentionVal" style="font-family:'EB Garamond',serif;font-size:22px;color:var(--warn);line-height:1;">—</div>
        </div>

        <div id="distSafe" class="dist-status-item" style="border-radius:9px;padding:11px 14px;background:rgba(76,175,125,0.08);border:1px solid rgba(76,175,125,0.2);display:flex;align-items:center;justify-content:space-between;transition:all 0.3s;">
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:10px;height:10px;border-radius:50%;background:var(--success);box-shadow:0 0 6px var(--success);flex-shrink:0;"></div>
            <div>
              <div style="font-size:12px;font-weight:700;color:var(--success);letter-spacing:0.04em;">SAFE</div>
              <div style="font-size:10px;color:var(--muted2);margin-top:1px;">&gt; 2 meter</div>
            </div>
          </div>
          <div id="distSafeVal" style="font-family:'EB Garamond',serif;font-size:22px;color:var(--success);line-height:1;">—</div>
        </div>

      </div>
    </div>

    <div class="rp-section">
      <div class="rp-title">Alert Log</div>
      <div id="alertLog">
        <div id="emptyAlert" style="font-size:12px;color:var(--muted2);text-align:center;padding:10px 0;">No Alert Yet</div>
      </div>
    </div>

  </aside>
</div>

<script>
// ── Audio ─────────────────────────────────────────────────────────────────
const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
function beep(freq, duration, volume, type) {
  try {
    const osc = audioCtx.createOscillator();
    const gain = audioCtx.createGain();
    osc.connect(gain); gain.connect(audioCtx.destination);
    osc.type = type || 'square'; osc.frequency.value = freq || 880;
    gain.gain.setValueAtTime(volume || 0.4, audioCtx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + (duration||100)/1000);
    osc.start(audioCtx.currentTime); osc.stop(audioCtx.currentTime + (duration||100)/1000);
  } catch(e) {}
}
function beepDanger()    { beep(1000, 800, 0.5, 'square'); }
function beepAttention() { beep(660,  160, 0.3, 'sine');   }

// ── State ─────────────────────────────────────────────────────────────────
const API_BASE       = 'http://localhost:5000';
let lastStatus       = 'idle';
let beepIntervalId   = null;
let pollIntervalId   = null;
let sessionStarted   = false;
let currentSessionId = null;
let sessionStartTime = null;
let lastAlertSent    = 0;
let lastAlertStatus  = '';
let frameCount       = 0;
let lastFpsTime      = performance.now();
const ALERT_INTERVAL = 5000;  // 5 detik — sama dengan Flask ALERT_LOG_INTERVAL
let _lastClosestDist = 0;

// ── API helpers ───────────────────────────────────────────────────────────
async function sendSession() {
  if (sessionStarted) return;
  sessionStarted = true;
  try {
    const res  = await fetch(API_BASE + '/api/monitoring/session', {
      method: 'POST', credentials: 'include',
      headers: {'Content-Type':'application/json'}, body: JSON.stringify({})
    });
    const data = await res.json();
    if (data.success) { currentSessionId = data.session_id; sessionStartTime = Date.now(); }
  } catch(e) {}
}

async function sendDuration() {
  if (!currentSessionId || !sessionStartTime) return;
  const duration = Math.round((Date.now() - sessionStartTime) / 1000);
  try {
    await fetch(API_BASE + '/api/monitoring/duration', {
      method: 'POST', credentials: 'include',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ session_id: currentSessionId, duration })
    });
  } catch(e) {}
  sessionStartTime = null; currentSessionId = null;
}

async function sendAlert(type, message) {
  const now = Date.now();
  // Throttle ketat: skip jika status sama dan belum lewat ALERT_INTERVAL
  if (type === lastAlertStatus && now - lastAlertSent < ALERT_INTERVAL) return;
  // Update state throttle dulu sebelum apapun
  lastAlertSent   = now;
  lastAlertStatus = type;
  // Kirim ke Flask — addAlert ke UI HANYA jika Flask sukses menyimpan (1 sumber kebenaran)
  try {
    const res  = await fetch(API_BASE + '/api/monitoring/alert', {
      method: 'POST', credentials: 'include',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ type, message })
    });
    const data = await res.json();
    if (data.success) {
      const d = _lastClosestDist || 0;
      if      (type === 'danger')    addAlert('\u{1F6A8} Object Too Close! ' + d.toFixed(1) + 'm from camera', '#e05252');
      else if (type === 'attention') addAlert('\u26A0\uFE0F Need Attention \u2014 Object ' + d.toFixed(1) + 'm', '#e09a30');
      else if (type === 'safe')      addAlert('\u2705 Safe \u2014 Distance > 2m', '#4caf7d');
    }
  } catch(e) {}
}

// ── Polling status dari Flask ─────────────────────────────────────────────
async function fetchStreamStatus() {
  try {
    const res  = await fetch(API_BASE + '/api/stream/status', { credentials: 'include' });
    const data = await res.json();
    if (!data.success) return;
    const { persons, worst_status, closest_dist } = data;
    document.getElementById('personCount').textContent = persons.length;
    updateStatusPanel(worst_status || 'idle', closest_dist || 99, persons.length);
    updateDistCards(persons);
    frameCount++;
    const now = performance.now();
    if (now - lastFpsTime >= 1000) {
      document.getElementById('fpsVal').textContent = frameCount;
      frameCount = 0; lastFpsTime = now;
    }
  } catch(e) {}
}

// ── Camera start ──────────────────────────────────────────────────────────
async function startCamera() {
  if (audioCtx.state === 'suspended') audioCtx.resume();
  const btn = document.getElementById('startBtn');
  btn.disabled = true; btn.textContent = 'Opening Camera ...';

  document.getElementById('noCam').style.display = 'none';
  document.getElementById('modelLoadingOverlay').style.display = 'flex';

  const img = document.getElementById('yoloStream');
  img.dataset.stopping = 'false';
  img.src = API_BASE + '/video_feed?' + Date.now();
  img.style.display = 'block';

  img.onload = async () => {
    document.getElementById('modelLoadingOverlay').style.display = 'none';
    document.getElementById('camUI').style.display = 'block';
    document.getElementById('closeCamWrap').style.display = 'block';
    document.getElementById('modelDot').classList.add('active');
    document.getElementById('modelStatus').textContent = 'YOLOv8 Active';
    const liveDot = document.getElementById('liveDot');
    liveDot.style.animation = ''; liveDot.style.background = ''; liveDot.style.boxShadow = '';
    document.getElementById('resVal').textContent = '640×480';
    await sendSession();
    startClock();
    pollIntervalId = setInterval(fetchStreamStatus, 300);
  };

  img.onerror = () => {
    if (img.dataset.stopping === 'true') return;
    document.getElementById('modelLoadingOverlay').style.display = 'none';
    document.getElementById('noCam').style.display = 'flex';
    img.style.display = 'none';
    btn.disabled = false; btn.textContent = 'Camera Activate';
    alert('Tidak bisa terhubung ke Flask stream. Pastikan app.py sudah berjalan.');
  };
}

// ── Clock ─────────────────────────────────────────────────────────────────
function startClock() {
  setInterval(() => {
    document.getElementById('timeStamp').textContent = new Date().toTimeString().slice(0,8);
  }, 1000);
}

// ── UI updates ────────────────────────────────────────────────────────────
function updateStatusPanel(status, closestDist, count) {
  _lastClosestDist = closestDist;
  const wrap   = document.getElementById('cameraWrap');
  const banner = document.getElementById('warningBanner');
  const bIcon  = document.getElementById('bannerIcon');
  const bText  = document.getElementById('bannerText');
  const navbar = document.getElementById('navbar');

  // Beep hanya saat status berubah
  if (status !== lastStatus) {
    clearInterval(beepIntervalId); beepIntervalId = null;
    if (status === 'danger')     { beepDanger(); beepIntervalId = setInterval(beepDanger, 1200); }
    else if (status === 'attention') { beepAttention(); }
    lastStatus = status;
  }

  // sendAlert dipanggil setiap poll — throttle dihandle di dalam sendAlert sendiri
  if (status === 'danger')          sendAlert('danger',    'Object Too Close! Jarak < 1 meter');
  else if (status === 'attention')  sendAlert('attention', 'Need Attention. Jarak 1-2 meter');
  else if (status === 'safe')       sendAlert('safe',      'Safe. Jarak > 2 meter');

  wrap.className   = 'camera-wrap ' + (status === 'idle' ? '' : status);
  navbar.className = 'navbar ' + (status === 'danger' ? 'danger' : status === 'attention' ? 'warn' : '');

  if (status === 'danger') {
    banner.className = 'cam-warning-banner danger';
    bIcon.textContent = '🚨'; bText.textContent = 'OBJECT TOO CLOSE! ' + closestDist.toFixed(1) + 'm';
  } else if (status === 'attention') {
    banner.className = 'cam-warning-banner attention';
    bIcon.textContent = '⚠️'; bText.textContent = 'NEED ATTENTION — ' + closestDist.toFixed(1) + 'm';
  } else if (status === 'safe') {
    banner.className = 'cam-warning-banner safe';
    bIcon.textContent = '✅'; bText.textContent = 'SAFE';
  } else {
    banner.className = 'cam-warning-banner';
  }
}

function updateDistCards(persons) {
  const vD = document.getElementById('distDangerVal');
  const vA = document.getElementById('distAttentionVal');
  const vS = document.getElementById('distSafeVal');
  const dD = document.getElementById('distDanger');
  const dA = document.getElementById('distAttention');
  const dS = document.getElementById('distSafe');
  dD.style.opacity = '0.4'; dA.style.opacity = '0.4'; dS.style.opacity = '0.4';
  vD.textContent = '—'; vA.textContent = '—'; vS.textContent = '—';
  if (!persons || persons.length === 0) return;
  persons.forEach(p => {
    if (p.dist < 1.0)      { dD.style.opacity = '1'; vD.textContent = p.dist.toFixed(1) + 'm'; }
    else if (p.dist < 2.0) { dA.style.opacity = '1'; vA.textContent = p.dist.toFixed(1) + 'm'; }
    else                   { dS.style.opacity = '1'; vS.textContent = p.dist.toFixed(1) + 'm'; }
  });
}

function addAlert(msg, color) {
  const time  = new Date().toTimeString().slice(0, 8);
  const log   = document.getElementById('alertLog');
  const empty = document.getElementById('emptyAlert');
  if (empty) empty.remove();
  const el = document.createElement('div');
  el.className = 'alert-item';
  el.innerHTML = `<div class="alert-dot" style="background:${color};box-shadow:0 0 5px ${color};flex-shrink:0;margin-top:4px;width:8px;height:8px;border-radius:50%;"></div>
    <div><div class="alert-msg">${msg}</div><div class="alert-time">${time}</div></div>`;
  log.prepend(el);
  const items = log.querySelectorAll('.alert-item');
  if (items.length > 8) items[items.length-1].remove();
}

// ── Stop camera ───────────────────────────────────────────────────────────
function stopCamera() {
  sendDuration();
  clearInterval(pollIntervalId); pollIntervalId = null;
  clearInterval(beepIntervalId); beepIntervalId = null;
  fetch(API_BASE + '/api/stream/stop', { method: 'POST', credentials: 'include' }).catch(()=>{});

  const img = document.getElementById('yoloStream');
  img.dataset.stopping = 'true';
  img.src = ''; img.style.display = 'none';

  lastStatus = 'idle'; sessionStarted = false;
  document.getElementById('camUI').style.display = 'none';
  document.getElementById('noCam').style.display = 'flex';
  document.getElementById('closeCamWrap').style.display = 'none';
  document.getElementById('modelDot').classList.remove('active');
  document.getElementById('modelStatus').textContent = 'Offline';
  document.getElementById('personCount').textContent = '0';
  document.getElementById('cameraWrap').className = 'camera-wrap';
  document.getElementById('navbar').className = 'navbar';
  document.getElementById('warningBanner').className = 'cam-warning-banner';
  ['distDanger','distAttention','distSafe'].forEach(id => {
    document.getElementById(id).style.opacity = '0.4';
  });
  document.getElementById('distDangerVal').textContent = '—';
  document.getElementById('distAttentionVal').textContent = '—';
  document.getElementById('distSafeVal').textContent = '—';
  const btn = document.getElementById('startBtn');
  btn.disabled = false; btn.textContent = 'Camera Activate';
  const liveDot = document.getElementById('liveDot');
  liveDot.style.animation = 'none'; liveDot.style.background = 'var(--muted2)'; liveDot.style.boxShadow = 'none';
}
</script>
</body>
</html>