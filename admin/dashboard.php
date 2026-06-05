<?php
require_once '../config.php';
$admin = require_admin('../login.php', '../profil.php');

// ── Ambil semua data dari Flask API ──────────────────────────
$stats_res = api_request('GET', '/api/admin/stats');
$users_res = api_request('GET', '/api/admin/users');

$stats   = $stats_res['stats']          ?? ['total_users'=>0,'active_users'=>0,'total_sessions'=>0,'total_alerts'=>0];
$spd     = $stats_res['sessions_per_day'] ?? [];   // [{day, cnt}]
$adist   = $stats_res['alert_dist']     ?? [];     // {danger:n, attention:n, safe:n}
$apd     = $stats_res['alerts_per_day'] ?? [];     // [{day, type, cnt}]
$users   = $users_res['users']          ?? [];     // [{id, username, email, status, joined, sessions, initials, alerts:[]}]

// Encode ke JSON untuk dipakai di JS
$j_stats  = json_encode($stats,  JSON_HEX_TAG);
$j_users  = json_encode($users,  JSON_HEX_TAG);
$j_spd    = json_encode($spd,    JSON_HEX_TAG);
$j_adist  = json_encode($adist,  JSON_HEX_TAG);
$j_apd    = json_encode($apd,    JSON_HEX_TAG);

$admin_initials = initials($admin['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DrivingAssist – Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    :root {
      --gold:#c9a227;--gold-dim:rgba(201,162,39,0.12);--gold-border:rgba(201,162,39,0.3);
      --bg:#080808;--bg2:#0f0f0f;--bg3:#161616;--bg4:#1e1e1e;
      --border:#2a2a2a;--text:#f0ece4;--muted:#888;--muted2:#555;
      --danger:#e05252;--danger-dim:rgba(224,82,82,0.12);--danger-border:rgba(224,82,82,0.3);
      --success:#4caf7d;--success-dim:rgba(76,175,125,0.12);--success-border:rgba(76,175,125,0.3);
      --warn:#e09a30;--warn-dim:rgba(224,154,48,0.12);--warn-border:rgba(224,154,48,0.3);
      --info:#4a9de0;--info-dim:rgba(74,157,224,0.12);
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    body{background:var(--bg);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;display:flex;flex-direction:column;}
    ::-webkit-scrollbar{width:4px;height:4px;}::-webkit-scrollbar-thumb{background:var(--border);border-radius:2px;}

    /* NAVBAR */
    .navbar{height:60px;background:var(--bg2);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 28px;flex-shrink:0;position:sticky;top:0;z-index:100;}
    .nav-left{display:flex;align-items:center;gap:12px;}
    .logo-icon{width:36px;height:36px;background:var(--gold);border-radius:9px;display:flex;align-items:center;justify-content:center;}
    .logo-text{font-family:'EB Garamond',serif;font-size:20px;color:var(--text);}
    .admin-badge{background:var(--gold-dim);border:1px solid var(--gold-border);color:var(--gold);font-size:10px;font-weight:600;letter-spacing:0.1em;text-transform:uppercase;padding:3px 8px;border-radius:20px;}
    .nav-right{display:flex;align-items:center;gap:18px;}
    .nav-time{font-size:11px;color:var(--muted);letter-spacing:0.04em;font-variant-numeric:tabular-nums;}
    .nav-avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#e05252,#7a1010);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;border:2px solid var(--border);}
    .nav-username{font-size:13px;color:var(--text);font-weight:500;}
    .btn-logout{padding:7px 14px;background:transparent;border:1px solid var(--border);border-radius:8px;color:var(--muted);font-size:12px;font-family:'Inter',sans-serif;cursor:pointer;transition:all 0.2s;}
    .btn-logout:hover{border-color:var(--danger);color:var(--danger);}

    /* LAYOUT */
    .main{display:flex;flex:1;overflow:hidden;}

    /* SIDEBAR */
    .sidebar{width:220px;flex-shrink:0;background:var(--bg2);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:20px 0;gap:2px;}
    .admin-card{margin:0 14px 20px;padding:14px 16px;background:var(--bg3);border:1px solid var(--border);border-radius:12px;}
    .admin-avatar{width:46px;height:46px;border-radius:50%;background:linear-gradient(135deg,#e05252,#7a1010);display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:700;color:#fff;margin:0 auto 8px;border:2px solid rgba(224,82,82,0.3);}
    .admin-name{text-align:center;font-size:13px;font-weight:600;color:var(--text);}
    .admin-role{text-align:center;font-size:10px;color:var(--gold);letter-spacing:0.08em;text-transform:uppercase;margin-top:3px;}
    .sidebar-section{padding:0 14px;margin-bottom:6px;}
    .sidebar-label{font-size:10px;text-transform:uppercase;letter-spacing:0.12em;color:var(--muted2);margin-bottom:4px;padding:0 8px;}
    .sidebar-item{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;font-size:13px;color:var(--muted);cursor:pointer;transition:all 0.15s;border:none;background:none;width:100%;text-align:left;}
    .sidebar-item:hover{background:var(--bg3);color:var(--text);}
    .sidebar-item.active{background:var(--gold-dim);color:var(--gold);}
    .sidebar-item svg{width:15px;height:15px;flex-shrink:0;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
    .sidebar-badge{margin-left:auto;background:var(--danger);color:#fff;font-size:10px;font-weight:700;padding:1px 6px;border-radius:10px;}

    /* CONTENT */
    .content{flex:1;padding:24px 28px;overflow-y:auto;display:flex;flex-direction:column;gap:22px;min-width:0;}
    .page{display:none;flex-direction:column;gap:22px;}
    .page.active{display:flex;}

    /* SECTION HEADER */
    .section-header{display:flex;align-items:flex-end;justify-content:space-between;}
    .section-title{font-family:'EB Garamond',serif;font-size:28px;color:var(--text);line-height:1;}
    .section-sub{font-size:12px;color:var(--muted);margin-top:4px;}

    /* STAT CARDS */
    .stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;}
    .stat-card{background:var(--bg2);border:1px solid var(--border);border-radius:14px;padding:18px 20px;display:flex;flex-direction:column;gap:8px;position:relative;overflow:hidden;transition:border-color 0.2s;}
    .stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;border-radius:14px 14px 0 0;}
    .stat-card.gold::before{background:var(--gold);}
    .stat-card.green::before{background:var(--success);}
    .stat-card.red::before{background:var(--danger);}
    .stat-card.blue::before{background:var(--info);}
    .stat-card:hover{border-color:#3a3a3a;}
    .stat-icon{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;}
    .stat-icon.gold{background:var(--gold-dim);}
    .stat-icon.green{background:var(--success-dim);}
    .stat-icon.red{background:var(--danger-dim);}
    .stat-icon.blue{background:var(--info-dim);}
    .stat-icon svg{width:16px;height:16px;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
    .stat-icon.gold svg{stroke:var(--gold);}
    .stat-icon.green svg{stroke:var(--success);}
    .stat-icon.red svg{stroke:var(--danger);}
    .stat-icon.blue svg{stroke:var(--info);}
    .stat-val{font-family:'EB Garamond',serif;font-size:34px;color:var(--text);line-height:1;}
    .stat-lbl{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:0.08em;}
    .stat-delta{font-size:11px;color:var(--success);margin-top:auto;}
    .stat-delta.neg{color:var(--danger);}

    /* CHARTS */
    .charts-row{display:grid;grid-template-columns:2fr 1fr;gap:16px;}
    .card{background:var(--bg2);border:1px solid var(--border);border-radius:14px;padding:22px 24px;}
    .card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;}
    .card-title{font-family:'EB Garamond',serif;font-size:18px;color:var(--text);}
    .card-sub{font-size:11px;color:var(--muted);margin-top:2px;}
    .card-actions{display:flex;gap:6px;}
    .chip{padding:5px 12px;border-radius:20px;font-size:11px;cursor:pointer;transition:all 0.15s;border:1px solid var(--border);color:var(--muted);background:transparent;font-family:'Inter',sans-serif;}
    .chip.active{background:var(--gold-dim);border-color:var(--gold-border);color:var(--gold);}
    .chip:hover:not(.active){border-color:#3a3a3a;color:var(--text);}
    .chart-wrap{position:relative;}
    .chart-wrap.h220{height:220px;}
    .chart-wrap.h180{height:180px;}

    /* DONUT LEGEND */
    .donut-legend{display:flex;flex-direction:column;gap:10px;margin-top:16px;}
    .donut-leg-item{display:flex;align-items:center;justify-content:space-between;font-size:12px;}
    .donut-leg-left{display:flex;align-items:center;gap:8px;color:var(--muted);}
    .donut-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;}
    .donut-leg-val{color:var(--text);font-weight:500;}

    /* USER TABLE */
    .table-toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;gap:12px;}
    .search-wrap{position:relative;flex:1;max-width:300px;}
    .search-wrap svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:14px;height:14px;stroke:var(--muted2);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;pointer-events:none;}
    .search-input{width:100%;padding:9px 14px 9px 36px;background:var(--bg3);border:1px solid var(--border);border-radius:9px;color:var(--text);font-size:13px;font-family:'Inter',sans-serif;outline:none;transition:border-color 0.2s;}
    .search-input:focus{border-color:#3a3a3a;}
    .search-input::placeholder{color:var(--muted2);}
    .filter-select{padding:9px 12px;background:var(--bg3);border:1px solid var(--border);border-radius:9px;color:var(--muted);font-size:12px;font-family:'Inter',sans-serif;outline:none;cursor:pointer;}
    .btn-sm{padding:9px 16px;border-radius:9px;font-size:12px;font-weight:600;cursor:pointer;transition:all 0.2s;border:none;font-family:'Inter',sans-serif;display:flex;align-items:center;gap:6px;}
    .btn-gold{background:var(--gold);color:#1a1000;}
    .btn-gold:hover{background:#d6ae30;}
    .btn-danger{background:var(--danger-dim);border:1px solid var(--danger-border);color:var(--danger);}
    .btn-danger:hover{background:rgba(224,82,82,0.2);}
    .btn-ghost{background:transparent;border:1px solid var(--border);color:var(--muted);}
    .btn-ghost:hover{border-color:var(--muted2);color:var(--text);}
    .user-table{width:100%;border-collapse:collapse;}
    .user-table th{font-size:10px;text-transform:uppercase;letter-spacing:0.1em;color:var(--muted2);padding:10px 14px;text-align:left;border-bottom:1px solid var(--border);font-weight:500;}
    .user-table td{padding:13px 14px;border-bottom:1px solid rgba(42,42,42,0.5);font-size:13px;vertical-align:middle;}
    .user-table tr:last-child td{border-bottom:none;}
    .user-table tr:hover td{background:rgba(255,255,255,0.015);}
    .user-avatar-sm{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--gold),#7a5f10);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#1a1000;flex-shrink:0;}
    .user-info{display:flex;align-items:center;gap:10px;}
    .user-name{font-weight:500;color:var(--text);}
    .user-email{font-size:11px;color:var(--muted);margin-top:1px;}
    .status-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:500;}
    .status-badge.active{background:var(--success-dim);color:var(--success);border:1px solid var(--success-border);}
    .status-badge.inactive{background:var(--bg4);color:var(--muted);border:1px solid var(--border);}
    .status-badge .dot{width:5px;height:5px;border-radius:50%;background:currentColor;}
    .action-btns{display:flex;gap:6px;}
    .icon-btn{width:30px;height:30px;border-radius:7px;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.15s;border:1px solid var(--border);background:transparent;}
    .icon-btn svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
    .icon-btn.view{color:var(--info);border-color:rgba(74,157,224,0.2);}
    .icon-btn.view:hover{background:var(--info-dim);border-color:rgba(74,157,224,0.4);}
    .icon-btn.del{color:var(--danger);border-color:rgba(224,82,82,0.2);}
    .icon-btn.del:hover{background:var(--danger-dim);border-color:var(--danger-border);}
    .pagination{display:flex;align-items:center;gap:6px;margin-top:16px;justify-content:flex-end;}
    .page-btn{width:30px;height:30px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:12px;cursor:pointer;transition:all 0.15s;border:1px solid var(--border);background:transparent;color:var(--muted);font-family:'Inter',sans-serif;}
    .page-btn:hover{border-color:#3a3a3a;color:var(--text);}
    .page-btn.active{background:var(--gold-dim);border-color:var(--gold-border);color:var(--gold);}

    /* ALERT LOG */
    .alert-row{display:flex;align-items:flex-start;gap:12px;padding:12px 16px;border-radius:10px;transition:background 0.15s;}
    .alert-row:hover{background:rgba(255,255,255,0.02);}
    .alert-row+.alert-row{border-top:1px solid rgba(42,42,42,0.5);}
    .alert-indicator{width:8px;height:8px;border-radius:50%;flex-shrink:0;margin-top:4px;}
    .alert-body{flex:1;min-width:0;}
    .alert-msg{font-size:13px;color:var(--text);}
    .alert-meta{display:flex;gap:14px;margin-top:4px;}
    .alert-meta span{font-size:11px;color:var(--muted);}
    .alert-meta strong{color:var(--muted2);font-weight:500;}
    .alert-type-badge{padding:2px 8px;border-radius:20px;font-size:10px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;flex-shrink:0;align-self:center;}
    .alert-type-badge.danger{background:var(--danger-dim);color:var(--danger);border:1px solid var(--danger-border);}
    .alert-type-badge.attention{background:var(--warn-dim);color:var(--warn);border:1px solid var(--warn-border);}
    .alert-type-badge.safe{background:var(--success-dim);color:var(--success);border:1px solid var(--success-border);}

    /* MODAL */
    .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.75);z-index:200;display:none;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(4px);}
    .modal-overlay.show{display:flex;}
    .modal{background:var(--bg2);border:1px solid var(--border);border-radius:16px;width:100%;max-width:480px;padding:28px;animation:modalIn 0.2s ease;}
    @keyframes modalIn{from{transform:scale(0.95);opacity:0}to{transform:scale(1);opacity:1}}
    .modal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px;}
    .modal-title{font-family:'EB Garamond',serif;font-size:22px;color:var(--text);}
    .modal-close{width:30px;height:30px;border-radius:7px;border:1px solid var(--border);background:transparent;color:var(--muted);cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;transition:all 0.15s;}
    .modal-close:hover{border-color:var(--muted2);color:var(--text);}
    .modal-user-hero{display:flex;align-items:center;gap:16px;padding:16px;background:var(--bg3);border-radius:12px;margin-bottom:20px;border:1px solid var(--border);}
    .modal-avatar{width:52px;height:52px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;color:#1a1000;background:linear-gradient(135deg,var(--gold),#7a5f10);border:2px solid var(--gold-border);flex-shrink:0;}
    .modal-username{font-size:16px;font-weight:600;color:var(--text);}
    .modal-email{font-size:12px;color:var(--muted);margin-top:2px;}
    .modal-joined{font-size:11px;color:var(--muted2);margin-top:4px;}
    .modal-stats-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:20px;}
    .modal-stat-box{background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:12px;text-align:center;}
    .modal-stat-val{font-family:'EB Garamond',serif;font-size:24px;color:var(--gold);}
    .modal-stat-lbl{font-size:10px;color:var(--muted2);text-transform:uppercase;letter-spacing:0.07em;margin-top:3px;}
    .modal-alert-list{display:flex;flex-direction:column;gap:6px;max-height:160px;overflow-y:auto;}
    .modal-alert-item{display:flex;align-items:center;gap:10px;padding:8px 12px;background:var(--bg3);border-radius:8px;font-size:12px;}
    .modal-alert-dot{width:6px;height:6px;border-radius:50%;flex-shrink:0;}
    .modal-alert-text{flex:1;color:var(--text);}
    .modal-alert-time{color:var(--muted2);font-size:11px;}
    .modal-footer{display:flex;justify-content:flex-end;gap:8px;margin-top:20px;padding-top:18px;border-top:1px solid var(--border);}

    /* DELETE CONFIRM */
    .del-modal{max-width:380px;text-align:center;}
    .del-icon{width:56px;height:56px;border-radius:50%;background:var(--danger-dim);border:1px solid var(--danger-border);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;}
    .del-icon svg{width:24px;height:24px;stroke:var(--danger);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
    .del-title{font-family:'EB Garamond',serif;font-size:22px;color:var(--text);margin-bottom:8px;}
    .del-desc{font-size:13px;color:var(--muted);line-height:1.6;}
    .del-username{color:var(--text);font-weight:600;}

    /* TOAST */
    .toast{position:fixed;bottom:24px;right:24px;z-index:999;background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:12px 18px;font-size:13px;color:var(--text);display:flex;align-items:center;gap:10px;box-shadow:0 8px 32px rgba(0,0,0,0.6);transform:translateY(70px);opacity:0;transition:all 0.35s cubic-bezier(0.34,1.56,0.64,1);white-space:nowrap;}
    .toast.show{transform:translateY(0);opacity:1;}
    .toast.success{border-color:var(--success-border);}
    .toast.error{border-color:var(--danger-border);}
    .toast.warn{border-color:var(--warn-border);}

    /* EMPTY STATE */
    .empty-state{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:48px;gap:12px;}
    .empty-state svg{width:40px;height:40px;stroke:var(--muted2);fill:none;stroke-width:1.5;}
    .empty-state p{font-size:13px;color:var(--muted2);text-align:center;}
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-left">
    <div class="logo-icon"><img src="shield.png" alt="logo" width="25" height="25"/></div>
    <span class="logo-text">DrivingAssist</span>
    <span class="admin-badge">Admin</span>
  </div>
  <div class="nav-right">
    <span class="nav-time" id="navTime">--:--:--</span>
    <div style="display:flex;align-items:center;gap:8px;">
      <div class="nav-avatar"><?= htmlspecialchars($admin_initials) ?></div>
      <span class="nav-username"><?= htmlspecialchars($admin['username']) ?></span>
    </div>
    <button class="btn-logout" onclick="window.location.href='../logout.php'">Logout</button>
  </div>
</nav>

<div class="main">
  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div style="padding:0 14px;margin-bottom:20px;">
      <div class="admin-card">
        <div class="admin-avatar"><?= htmlspecialchars($admin_initials) ?></div>
        <div class="admin-name"><?= htmlspecialchars($admin['username']) ?></div>
        <div class="admin-role">Administrator</div>
      </div>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-label">MENU</div>
      <button class="sidebar-item active" onclick="showPage('overview',this)">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
        Overview
      </button>
      <button class="sidebar-item" onclick="showPage('users',this)">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Users Manage
        <span class="sidebar-badge" id="sidebarUserCount"><?= count($users) ?></span>
      </button>
      <button class="sidebar-item" onclick="showPage('monitoring',this)">
        <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        Monitoring
      </button>
      <button class="sidebar-item" onclick="showPage('alerts',this)">
        <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        Log Alert
        <span class="sidebar-badge" id="sidebarAlertCount"><?= $stats['total_alerts'] ?></span>
      </button>
    </div>
  </aside>

  <!-- CONTENT -->
  <main class="content">

    <!-- PAGE: OVERVIEW -->
    <div class="page active" id="page-overview">
      <div class="section-header">
        <div>
          <div class="section-title">Overview</div>
          <div class="section-sub">Summary of DrivingAssist Platform Activities</div>
        </div>
      </div>

      <div class="stats-row">
        <div class="stat-card gold">
          <div class="stat-icon gold">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div class="stat-val"><?= $stats['total_users'] ?></div>
          <div class="stat-lbl">Total User</div>
        </div>
        <div class="stat-card green">
          <div class="stat-icon green">
            <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
          </div>
          <div class="stat-val"><?= $stats['total_sessions'] ?></div>
          <div class="stat-lbl">Total Monitoring Sessions</div>
        </div>
        <div class="stat-card red">
          <div class="stat-icon red">
            <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          </div>
          <div class="stat-val"><?= $stats['total_alerts'] ?></div>
          <div class="stat-lbl">Total Log Alert</div>
        </div>
        <div class="stat-card blue">
          <div class="stat-icon blue">
            <svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
          </div>
          <div class="stat-val"><?= $stats['active_users'] ?></div>
          <div class="stat-lbl">User Active</div>
          <div class="stat-delta">From <?= $stats['total_users'] ?> Total</div>
        </div>
      </div>

      <div class="charts-row">
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Monitoring Sessions Per Day</div>
              <div class="card-sub">Last 7 Days — All Users</div>
            </div>
          </div>
          <div class="chart-wrap h220"><canvas id="sessionChart"></canvas></div>
        </div>
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Alert Distribution</div>
              <div class="card-sub">By Type</div>
            </div>
          </div>
          <div class="chart-wrap h180"><canvas id="alertDonut"></canvas></div>
          <div class="donut-legend">
            <div class="donut-leg-item">
              <div class="donut-leg-left"><div class="donut-dot" style="background:#e05252"></div>Danger</div>
              <div class="donut-leg-val"><?= $adist['danger'] ?? 0 ?></div>
            </div>
            <div class="donut-leg-item">
              <div class="donut-leg-left"><div class="donut-dot" style="background:#e09a30"></div>Attention</div>
              <div class="donut-leg-val"><?= $adist['attention'] ?? 0 ?></div>
            </div>
            <div class="donut-leg-item">
              <div class="donut-leg-left"><div class="donut-dot" style="background:#4caf7d"></div>Safe</div>
              <div class="donut-leg-val"><?= $adist['safe'] ?? 0 ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Users -->
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Newest Users</div>
            <div class="card-sub">Latest Registrants</div>
          </div>
          <button class="btn-sm btn-ghost" onclick="showPage('users',null)">See All →</button>
        </div>
        <table class="user-table">
          <thead><tr><th>Users</th><th>Status</th><th>Monitoring</th><th>Joined</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach (array_slice($users, 0, 4) as $u): ?>
          <tr>
            <td>
              <div class="user-info">
                <div class="user-avatar-sm"><?= htmlspecialchars($u['initials']) ?></div>
                <div>
                  <div class="user-name"><?= htmlspecialchars($u['username']) ?></div>
                  <div class="user-email"><?= htmlspecialchars($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <span class="status-badge <?= $u['status'] ?>">
                <span class="dot"></span>
                <?= $u['status'] === 'active' ? 'Active' : 'Not Active' ?>
              </span>
            </td>
            <td><span style="color:var(--text);font-weight:500;"><?= $u['sessions'] ?> Session</span></td>
            <td style="color:var(--muted);font-size:12px;"><?= htmlspecialchars($u['joined']) ?></td>
            <td>
              <div class="action-btns">
                <button class="icon-btn view" onclick="viewUser(<?= $u['id'] ?>)" title="Detail">
                  <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
                <button class="icon-btn del" onclick="confirmDelete(<?= $u['id'] ?>,<?= json_encode($u['username']) ?>)" title="Delete">
                  <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M9 6V4h6v2"/></svg>
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div><!-- /page-overview -->

    <!-- PAGE: USERS -->
    <div class="page" id="page-users">
      <div class="section-header">
        <div>
          <div class="section-title">Users Manage</div>
          <div class="section-sub">View And Delete Registered User Accounts</div>
        </div>
      </div>
      <div class="card">
        <div class="table-toolbar">
          <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input class="search-input" type="text" placeholder="Find Username Or Email..." id="userSearch" oninput="filterUsers()"/>
          </div>
          <select class="filter-select" id="statusFilter" onchange="filterUsers()">
            <option value="all">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Not Active</option>
          </select>
        </div>
        <table class="user-table">
          <thead><tr><th>Users</th><th>Status</th><th>Monitoring</th><th>Joined</th><th>Action</th></tr></thead>
          <tbody id="usersTableBody"></tbody>
        </table>
        <div class="pagination" id="userPagination"></div>
      </div>
    </div>

    <!-- PAGE: MONITORING -->
    <div class="page" id="page-monitoring">
      <div class="section-header">
        <div>
          <div class="section-title">Monitoring</div>
          <div class="section-sub">Monitoring Session Statistics Per User</div>
        </div>
      </div>
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Monitoring Sessions Per User</div>
            <div class="card-sub">Total Sessions</div>
          </div>
        </div>
        <div class="chart-wrap" style="height:280px;"><canvas id="userMonChart"></canvas></div>
      </div>
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">Detail Monitoring</div>
            <div class="card-sub">Details Per User</div>
          </div>
        </div>
        <table class="user-table">
          <thead><tr><th>Users</th><th>Total Session</th><th>Last Activity</th></tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div class="user-info">
                <div class="user-avatar-sm"><?= htmlspecialchars($u['initials']) ?></div>
                <div><div class="user-name"><?= htmlspecialchars($u['username']) ?></div></div>
              </div>
            </td>
            <td><span style="color:var(--gold);font-weight:600;"><?= $u['sessions'] ?></span></td>
            <td style="color:var(--muted);font-size:12px;"><?= htmlspecialchars($u['joined']) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- PAGE: ALERTS -->
    <div class="page" id="page-alerts">
      <div class="section-header">
        <div>
          <div class="section-title">Log Alert</div>
          <div class="section-sub">All Safety Notifications From All Users</div>
        </div>
      </div>
      <div class="charts-row">
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Alert Per Day</div>
              <div class="card-sub">Last 7 Days</div>
            </div>
          </div>
          <div class="chart-wrap h220"><canvas id="alertLineChart"></canvas></div>
        </div>
        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Alert Per User</div>
              <div class="card-sub">Total Of All Types</div>
            </div>
          </div>
          <div class="chart-wrap h220"><canvas id="alertPerUserChart"></canvas></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header">
          <div>
            <div class="card-title">All Alert Logs</div>
            <div class="card-sub" id="alertCountLabel"><?= $stats['total_alerts'] ?> Alert Recorded</div>
          </div>
          <div class="card-actions">
            <button class="chip active" onclick="filterAlerts('all',this)">All</button>
            <button class="chip" onclick="filterAlerts('danger',this)">Danger</button>
            <button class="chip" onclick="filterAlerts('attention',this)">Attention</button>
            <button class="chip" onclick="filterAlerts('safe',this)">Safe</button>
          </div>
        </div>
        <div id="alertLogList"></div>
      </div>
    </div>

  </main>
</div>

<!-- VIEW USER MODAL -->
<div class="modal-overlay" id="viewModal">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">User Detail</div>
      <button class="modal-close" onclick="closeModal('viewModal')">✕</button>
    </div>
    <div class="modal-user-hero">
      <div class="modal-avatar" id="modalAvatar"></div>
      <div>
        <div class="modal-username" id="modalName">—</div>
        <div class="modal-email" id="modalEmail">—</div>
        <div class="modal-joined" id="modalJoined">—</div>
      </div>
    </div>
    <div class="modal-stats-grid">
      <div class="modal-stat-box">
        <div class="modal-stat-val" id="modalSessions">—</div>
        <div class="modal-stat-lbl">Total Session</div>
      </div>
      <div class="modal-stat-box">
        <div class="modal-stat-val" id="modalAlerts">—</div>
        <div class="modal-stat-lbl">Total Alert</div>
      </div>
      <div class="modal-stat-box">
        <div class="modal-stat-val" id="modalDanger">—</div>
        <div class="modal-stat-lbl">Danger</div>
      </div>
    </div>
    <div style="font-size:11px;text-transform:uppercase;letter-spacing:0.1em;color:var(--muted2);margin-bottom:8px;">Last Alert</div>
    <div class="modal-alert-list" id="modalAlertList"></div>
    <div class="modal-footer">
      <button class="btn-sm btn-ghost" onclick="closeModal('viewModal')">Close</button>
      <button class="btn-sm btn-gold" id="modalResetBtn">Reset Password</button>
      <button class="btn-sm btn-danger" id="modalDeleteBtn">Delete User</button>
    </div>
  </div>
</div>

<!-- RESET PASSWORD MODAL -->
<div class="modal-overlay" id="resetModal">
  <div class="modal del-modal">
    <div class="modal-header">
      <div class="modal-title">Reset Password</div>
      <button class="modal-close" onclick="closeModal('resetModal')">✕</button>
    </div>
    <div style="font-size:13px;color:var(--muted);margin-bottom:16px;">Set new password for <span style="color:var(--gold);font-weight:600;" id="resetUserName">—</span></div>
    <input type="password" id="resetPwInput" placeholder="Enter new password" style="width:100%;padding:10px 14px;background:var(--bg3);border:1px solid var(--border);border-radius:9px;color:var(--text);font-size:13px;outline:none;box-sizing:border-box;margin-bottom:8px;">
    <div id="resetPwHint" style="font-size:11px;color:var(--muted2);margin-bottom:16px;">Minimum 8 characters</div>
    <div class="modal-footer" style="justify-content:center;">
      <button class="btn-sm btn-ghost" onclick="closeModal('resetModal')">Cancel</button>
      <button class="btn-sm btn-gold" id="confirmResetBtn">Reset Password</button>
    </div>
  </div>
</div>
<div class="modal-overlay" id="deleteModal">
  <div class="modal del-modal">
    <div class="del-icon">
      <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
    </div>
    <div class="del-title">Delete User?</div>
    <div class="del-desc">Account <span class="del-username" id="delUserName">—</span> will be permanently deleted along with all monitoring data and alert logs.</div>
    <div class="modal-footer" style="justify-content:center;">
      <button class="btn-sm btn-ghost" onclick="closeModal('deleteModal')">Cancel</button>
      <button class="btn-sm btn-danger" id="confirmDeleteBtn">Yes, Delete</button>
    </div>
  </div>
</div>

<!-- TOAST -->
<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>
// ── DATA DARI PHP (Flask API) ──────────────────────────────────────────────
const allUsers  = <?= $j_users ?>;
const statsData = <?= $j_stats ?>;
const spdData   = <?= $j_spd ?>;     // [{day:'2025-06-01', cnt:3}, ...]
const adistData = <?= $j_adist ?>;   // {danger:5, attention:4, safe:3}
const apdData   = <?= $j_apd ?>;     // [{day:'...', type:'danger', cnt:2}, ...]

// ── HELPERS ───────────────────────────────────────────────────────────────
function buildLast7() {
  const days = [];
  for (let i = 6; i >= 0; i--) {
    const d = new Date(); d.setDate(d.getDate() - i);
    const key = d.toISOString().slice(0, 10);
    days.push({ key, label: i === 0 ? 'Today' : d.toLocaleDateString('en', {weekday:'short'}) });
  }
  return days;
}
const last7 = buildLast7();

// ── CLOCK ─────────────────────────────────────────────────────────────────
function tick() { document.getElementById('navTime').textContent = new Date().toTimeString().slice(0,8); }
tick(); setInterval(tick, 1000);

// ── TOAST ─────────────────────────────────────────────────────────────────
let toastTimer;
function showToast(type, msg) {
  const el = document.getElementById('toast');
  document.getElementById('toastMsg').textContent = msg;
  el.className = 'toast show ' + type;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.className = 'toast', 3200);
}

// ── NAVIGATION ────────────────────────────────────────────────────────────
function showPage(id, btn) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.sidebar-item').forEach(b => b.classList.remove('active'));
  document.getElementById('page-' + id).classList.add('active');
  if (btn) btn.classList.add('active');
  // Kirim activity log ke Flask
  fetch('http://localhost:5000/api/admin/activity', {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ page: id })
  }).catch(() => {});
}

// ── MODAL ─────────────────────────────────────────────────────────────────
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
document.querySelectorAll('.modal-overlay').forEach(o => {
  o.addEventListener('click', e => { if (e.target === o) o.classList.remove('show'); });
});

// ── USERS TABLE ───────────────────────────────────────────────────────────
let filteredUsers = [...allUsers];

function filterUsers() {
  const q = document.getElementById('userSearch').value.toLowerCase();
  const s = document.getElementById('statusFilter').value;
  filteredUsers = allUsers.filter(u =>
    (s === 'all' || u.status === s) &&
    (u.username.toLowerCase().includes(q) || u.email.toLowerCase().includes(q))
  );
  renderUsersTable();
}

function renderUsersTable() {
  const tbody = document.getElementById('usersTableBody');
  if (!filteredUsers.length) {
    tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
      <p>No users found</p></div></td></tr>`;
    return;
  }
  tbody.innerHTML = filteredUsers.map(u => `
    <tr>
      <td><div class="user-info">
        <div class="user-avatar-sm">${u.initials}</div>
        <div><div class="user-name">${u.username}</div><div class="user-email">${u.email}</div></div>
      </div></td>
      <td><span class="status-badge ${u.status}"><span class="dot"></span>${u.status === 'active' ? 'Active' : 'Not Active'}</span></td>
      <td><span style="color:var(--text);font-weight:500;">${u.sessions} session</span></td>
      <td style="color:var(--muted);font-size:12px;">${u.joined}</td>
      <td><div class="action-btns">
        <button class="icon-btn view" onclick="viewUser(${u.id})" title="Detail">
          <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
        <button class="icon-btn del" onclick="confirmDelete(${u.id}, '${u.username}')" title="Delete">
          <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M9 6V4h6v2"/></svg>
        </button>
      </div></td>
    </tr>`).join('');
}
renderUsersTable();

// ── VIEW USER MODAL ───────────────────────────────────────────────────────
function viewUser(id) {
  const u = allUsers.find(x => x.id === id);
  if (!u) return;
  document.getElementById('modalAvatar').textContent   = u.initials;
  document.getElementById('modalName').textContent     = u.username;
  document.getElementById('modalEmail').textContent    = u.email;
  document.getElementById('modalJoined').textContent   = 'Joined: ' + u.joined;
  document.getElementById('modalSessions').textContent = u.sessions;
  document.getElementById('modalAlerts').textContent   = u.alerts.length;
  document.getElementById('modalDanger').textContent   = u.alerts.filter(a => a.type === 'danger').length;
  const colors = { danger:'#e05252', attention:'#e09a30', safe:'#4caf7d' };
  document.getElementById('modalAlertList').innerHTML  = u.alerts.length
    ? u.alerts.map(a => `<div class="modal-alert-item">
        <div class="modal-alert-dot" style="background:${colors[a.type]}"></div>
        <div class="modal-alert-text">${a.msg}</div>
        <div class="modal-alert-time">${a.date} ${a.time}</div>
      </div>`).join('')
    : '<div style="text-align:center;padding:20px;color:var(--muted2);font-size:12px;">No alerts</div>';
  document.getElementById('modalDeleteBtn').onclick = () => { closeModal('viewModal'); confirmDelete(id, u.username); };
  document.getElementById('modalResetBtn').onclick  = () => { closeModal('viewModal'); openResetModal(id, u.username); };
  document.getElementById('viewModal').classList.add('show');
}

// ── RESET PASSWORD ────────────────────────────────────────────────────────
let resetTarget = null;
function openResetModal(id, name) {
  resetTarget = id;
  document.getElementById('resetUserName').textContent = name;
  document.getElementById('resetPwInput').value = '';
  document.getElementById('resetPwHint').textContent = 'Minimum 8 characters';
  document.getElementById('resetPwHint').style.color = 'var(--muted2)';
  document.getElementById('resetModal').classList.add('show');
}

document.getElementById('confirmResetBtn').onclick = async () => {
  const newPassword = document.getElementById('resetPwInput').value;
  if (newPassword.length < 8) {
    document.getElementById('resetPwHint').textContent = '⚠ Password must be at least 8 characters';
    document.getElementById('resetPwHint').style.color = 'var(--danger)';
    return;
  }
  try {
    const res  = await fetch(`http://localhost:5000/api/admin/users/${resetTarget}/reset-password`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'include',
      body: JSON.stringify({ new_password: newPassword })
    });
    const data = await res.json();
    closeModal('resetModal');
    if (data.success) {
      showToast('success', '🔑 Password Reset Successfully');
    } else {
      showToast('error', data.message || 'Gagal reset password');
    }
  } catch(e) {
    showToast('error', '❌ Connection error');
  }
  resetTarget = null;
};

// ── DELETE USER ───────────────────────────────────────────────────────────
let deleteTarget = null;
function confirmDelete(id, name) {
  deleteTarget = id;
  document.getElementById('delUserName').textContent = name;
  document.getElementById('deleteModal').classList.add('show');
}

document.getElementById('confirmDeleteBtn').onclick = async () => {
  if (!deleteTarget) return;
  try {
    const res  = await fetch(`http://localhost:5000/api/admin/users/${deleteTarget}`, { method:'DELETE', credentials:'include' });
    const data = await res.json();
    closeModal('deleteModal');
    if (data.success) {
      showToast('success', '🗑️ User berhasil dihapus');
      setTimeout(() => location.reload(), 1200);
    } else {
      showToast('error', data.message || 'Gagal menghapus user');
    }
  } catch(e) {
    showToast('error', '❌ Connection error');
  }
  deleteTarget = null;
};

// ── ALERT LOG ─────────────────────────────────────────────────────────────
const allAlerts = allUsers.flatMap(u => u.alerts.map(a => ({ ...a, user: u.username })));
const alertColors = { danger:'#e05252', attention:'#e09a30', safe:'#4caf7d' };
const alertLabels = { danger:'Danger', attention:'Attention', safe:'Safe' };

function filterAlerts(type, btn) {
  document.querySelectorAll('#page-alerts .chip').forEach(c => c.classList.remove('active'));
  btn.classList.add('active');
  const filtered = type === 'all' ? allAlerts : allAlerts.filter(a => a.type === type);
  document.getElementById('alertCountLabel').textContent = filtered.length + ' Alert Recorded';
  const el = document.getElementById('alertLogList');
  el.innerHTML = filtered.length
    ? filtered.map(a => `
        <div class="alert-row">
          <div class="alert-indicator" style="background:${alertColors[a.type]};box-shadow:0 0 5px ${alertColors[a.type]};"></div>
          <div class="alert-body">
            <div class="alert-msg">${a.msg}</div>
            <div class="alert-meta">
              <span><strong>User:</strong> ${a.user}</span>
              <span><strong>Date:</strong> ${a.date}</span>
              <span><strong>Time:</strong> ${a.time}</span>
            </div>
          </div>
          <span class="alert-type-badge ${a.type}">${alertLabels[a.type]}</span>
        </div>`).join('')
    : '<div class="empty-state"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><p>No alerts for this filter</p></div>';
}
filterAlerts('all', document.querySelector('#page-alerts .chip'));

// ── CHARTS ────────────────────────────────────────────────────────────────
const CHART_SCALE = {
  x: { grid:{display:false}, ticks:{color:'#555',font:{size:11}}, border:{display:false} },
  y: { grid:{color:'rgba(255,255,255,0.04)'}, ticks:{color:'#555',font:{size:11}}, border:{display:false}, beginAtZero:true }
};

// Session chart (last 7 days from DB)
new Chart(document.getElementById('sessionChart').getContext('2d'), {
  type: 'line',
  data: {
    labels: last7.map(r => r.label),
    datasets: [{
      data: last7.map(r => { const f = spdData.find(x => x.day === r.key); return f ? f.cnt : 0; }),
      borderColor:'#c9a227', backgroundColor:'rgba(201,162,39,0.08)',
      tension:0.4, fill:true, pointBackgroundColor:'#c9a227', pointRadius:4, borderWidth:2
    }]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{display:false}, tooltip:{backgroundColor:'#1e1e1e',borderColor:'#2a2a2a',borderWidth:1,bodyColor:'#f0ece4',callbacks:{label:c=>` ${c.parsed.y} Session`}} },
    scales: CHART_SCALE
  }
});

// Alert donut
new Chart(document.getElementById('alertDonut').getContext('2d'), {
  type: 'doughnut',
  data: {
    labels: ['Danger','Attention','Safe'],
    datasets: [{ data:[adistData.danger||0, adistData.attention||0, adistData.safe||0], backgroundColor:['#e05252','#e09a30','#4caf7d'], borderWidth:0, hoverOffset:4 }]
  },
  options: { responsive:true, maintainAspectRatio:false, cutout:'72%', plugins:{legend:{display:false}} }
});

// User monitoring bar chart
new Chart(document.getElementById('userMonChart').getContext('2d'), {
  type: 'bar',
  data: {
    labels: allUsers.map(u => u.username.split('_')[0]),
    datasets: [{ data: allUsers.map(u => u.sessions), backgroundColor:'rgba(201,162,39,0.7)', borderRadius:6 }]
  },
  options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:CHART_SCALE }
});

// Alert line chart (last 7 days)
new Chart(document.getElementById('alertLineChart').getContext('2d'), {
  type: 'line',
  data: {
    labels: last7.map(r => r.label),
    datasets: [
      {
        data: last7.map(r => { const f = apdData.find(x => x.day===r.key && x.type==='danger'); return f?f.cnt:0; }),
        label:'Danger', borderColor:'#e05252', backgroundColor:'rgba(224,82,82,0.08)',
        tension:0.4, fill:true, pointBackgroundColor:'#e05252', pointRadius:4, borderWidth:2
      },
      {
        data: last7.map(r => { const f = apdData.find(x => x.day===r.key && x.type==='attention'); return f?f.cnt:0; }),
        label:'Attention', borderColor:'#e09a30', backgroundColor:'rgba(224,154,48,0.05)',
        tension:0.4, fill:false, pointBackgroundColor:'#e09a30', pointRadius:4, borderWidth:2
      },
    ]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{display:true, labels:{color:'#888',font:{size:11},boxWidth:10,padding:16}}, tooltip:{backgroundColor:'#1e1e1e',borderColor:'#2a2a2a',borderWidth:1,bodyColor:'#f0ece4'} },
    scales: CHART_SCALE
  }
});

// Alert per user stacked bar
new Chart(document.getElementById('alertPerUserChart').getContext('2d'), {
  type: 'bar',
  data: {
    labels: allUsers.map(u => u.username.split('_')[0]),
    datasets: [
      { data: allUsers.map(u => u.alerts.filter(a=>a.type==='danger').length),    label:'Danger',    backgroundColor:'rgba(224,82,82,0.75)',  borderRadius:4, stack:'s' },
      { data: allUsers.map(u => u.alerts.filter(a=>a.type==='attention').length), label:'Attention', backgroundColor:'rgba(224,154,48,0.75)', borderRadius:4, stack:'s' },
      { data: allUsers.map(u => u.alerts.filter(a=>a.type==='safe').length),      label:'Safe',      backgroundColor:'rgba(76,175,125,0.75)', borderRadius:4, stack:'s' },
    ]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{display:true, labels:{color:'#888',font:{size:11},boxWidth:10}} },
    scales: { ...CHART_SCALE, x:{...CHART_SCALE.x, stacked:true}, y:{...CHART_SCALE.y, stacked:true} }
  }
});
</script>
</body>
</html>