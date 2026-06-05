<?php
require_once 'config.php';
$user = require_login('login.php');

// Ambil monitoring stats dari Flask
$mon_res = api_request('GET', '/api/monitoring/my-stats');
$per_day = $mon_res['per_day'] ?? [];
$total   = $mon_res['total']   ?? 0;
$today   = $mon_res['today']   ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DrivingAssist – Profile</title>
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    :root {
      --gold:#c9a227;--bg:#080808;--bg2:#0f0f0f;--bg3:#161616;--bg4:#1e1e1e;
      --border:#2a2a2a;--text:#f0ece4;--muted:#888;--muted2:#555;
      --danger:#e05252;--success:#4caf7d;--warn:#e09a30;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    body{background:var(--bg);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;display:flex;flex-direction:column;}

    .navbar{height:60px;background:var(--bg2);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 28px;position:sticky;top:0;z-index:100;}
    .nav-left{display:flex;align-items:center;gap:12px;}
    .logo-icon{width:36px;height:36px;background:var(--gold);border-radius:9px;display:flex;align-items:center;justify-content:center;}
    .logo-text{font-family:'EB Garamond',serif;font-size:20px;color:var(--text);}
    .nav-right{display:flex;align-items:center;gap:20px;}
    .nav-avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--gold),#7a5f10);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:600;color:#1a1000;border:2px solid var(--border);}
    .btn-logout{padding:7px 14px;background:transparent;border:1px solid #2a2a2a;border-radius:8px;color:#888;font-size:12px;font-family:'Inter',sans-serif;cursor:pointer;transition:all 0.2s;}
    .btn-logout:hover{border-color:#e05252;color:#e05252;}

    .main{display:flex;flex:1;overflow:hidden;}

    .sidebar{width:220px;flex-shrink:0;background:var(--bg2);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:24px 0;}
    .sidebar-section{padding:0 16px;}
    .sidebar-label{font-size:10px;text-transform:uppercase;letter-spacing:0.12em;color:var(--muted2);margin-bottom:6px;padding:0 8px;}
    .sidebar-item{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;font-size:13px;color:var(--muted);cursor:pointer;transition:all 0.15s;text-decoration:none;}
    .sidebar-item:hover{background:var(--bg3);color:var(--text);}
    .sidebar-item.active{background:rgba(201,162,39,0.12);color:var(--gold);}
    .sidebar-item svg{width:16px;height:16px;flex-shrink:0;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
    .profile-card-sb{margin:0 16px 24px;padding:16px;background:var(--bg3);border:1px solid var(--border);border-radius:12px;}
    .avatar-sb{width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--gold),#7a5f10);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:600;color:#1a1000;margin:0 auto 10px;border:2px solid rgba(201,162,39,0.3);}
    .name-sb{text-align:center;font-size:14px;font-weight:600;color:var(--text);}

    .content{flex:1;padding:28px 32px;overflow-y:auto;display:flex;flex-direction:column;gap:20px;min-width:0;}
    .two-col{display:grid;grid-template-columns:1fr 1fr;gap:20px;width:100%;align-items:start;}

    /* PASSWORD CARD */
    .pw-card{background:var(--bg2);border:1px solid var(--border);border-radius:16px;padding:24px 26px;}
    .pw-card-title{font-family:'EB Garamond',serif;font-size:20px;color:var(--text);margin-bottom:6px;display:flex;align-items:center;gap:10px;}
    .pw-card-title svg{width:18px;height:18px;stroke:var(--gold);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
    .pw-card-sub{font-size:12px;color:var(--muted);margin-bottom:20px;}
    .divider{height:1px;background:var(--border);margin:0 0 20px;}

    .form-group{display:flex;flex-direction:column;gap:7px;margin-bottom:16px;}
    .form-label{font-size:11px;text-transform:uppercase;letter-spacing:0.09em;color:var(--muted);}
    .form-input-wrap{position:relative;}
    .form-input{width:100%;padding:11px 42px 11px 14px;background:var(--bg3);border:1px solid var(--border);border-radius:9px;color:var(--text);font-size:13px;font-family:'Inter',sans-serif;outline:none;transition:border-color 0.2s,box-shadow 0.2s;}
    .form-input:focus{border-color:rgba(201,162,39,0.6);box-shadow:0 0 0 3px rgba(201,162,39,0.08);}
    .form-input.error{border-color:rgba(224,82,82,0.5);}
    .form-input.ok{border-color:rgba(76,175,125,0.5);}
    .form-input::placeholder{color:var(--muted2);}
    .toggle-pw{position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--muted2);background:none;border:none;padding:0;display:flex;transition:color 0.15s;}
    .toggle-pw:hover{color:var(--muted);}
    .toggle-pw svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.8;}
    .form-hint{font-size:11px;color:var(--muted2);min-height:16px;}
    .form-hint.error{color:var(--danger);}
    .form-hint.ok{color:var(--success);}
    .pw-bar-row{display:flex;gap:4px;margin-bottom:5px;}
    .pw-seg{height:3px;flex:1;border-radius:2px;background:var(--bg4);transition:background 0.3s;}
    .pw-seg.weak{background:var(--danger);}
    .pw-seg.medium{background:var(--warn);}
    .pw-seg.strong{background:var(--success);}
    .pw-str-label{font-size:10px;color:var(--muted2);}

    .btn-row{display:flex;gap:10px;margin-top:4px;}
    .btn{padding:10px 20px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.2s;border:none;font-family:'Inter',sans-serif;display:flex;align-items:center;gap:8px;}
    .btn-gold{background:var(--gold);color:#1a1000;}
    .btn-gold:hover:not(:disabled){background:#d6ae30;}
    .btn-gold:disabled{background:#4a3a0a;color:#7a6020;cursor:not-allowed;}
    .btn-ghost{background:transparent;border:1px solid var(--border);color:var(--muted);}
    .btn-ghost:hover{border-color:var(--muted2);color:var(--text);}

    /* CHART CARD */
    .chart-card{background:var(--bg2);border:1px solid var(--border);border-radius:16px;padding:24px 26px;display:flex;flex-direction:column;}
    .chart-card-title{font-family:'EB Garamond',serif;font-size:20px;color:var(--text);margin-bottom:4px;display:flex;align-items:center;gap:10px;}
    .chart-card-title svg{width:18px;height:18px;stroke:var(--gold);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;}
    .chart-card-sub{font-size:12px;color:var(--muted);margin-bottom:18px;}
    .stat-row{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:18px;}
    .stat-box{background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:12px 14px;}
    .stat-val{font-family:'EB Garamond',serif;font-size:26px;color:var(--gold);line-height:1;}
    .stat-lbl{font-size:10px;color:var(--muted2);text-transform:uppercase;letter-spacing:0.08em;margin-top:4px;}
    .chart-wrap{position:relative;height:180px;}

    /* TOAST */
    .toast{position:fixed;bottom:28px;right:28px;z-index:999;background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:13px 18px;font-size:13px;color:var(--text);display:flex;align-items:center;gap:10px;box-shadow:0 8px 32px rgba(0,0,0,0.5);transform:translateY(70px);opacity:0;transition:all 0.35s cubic-bezier(0.34,1.56,0.64,1);}
    .toast.show{transform:translateY(0);opacity:1;}
    .toast.success{border-color:rgba(76,175,125,0.4);}
    .toast.error{border-color:rgba(224,82,82,0.4);}
    ::-webkit-scrollbar{width:4px;}::-webkit-scrollbar-thumb{background:var(--border);border-radius:2px;}
  </style>
</head>
<body>

<nav class="navbar">
  <div class="nav-left">
    <div class="logo-icon"><img src="shield.png" alt="logo" width="25" height="25"/></div>
    <span class="logo-text">DrivingAssist</span>
  </div>
  <div class="nav-right">
    <div style="display:flex;align-items:center;gap:10px;">
      <div class="nav-avatar"><?= htmlspecialchars(initials($user['username'])) ?></div>
      <span style="font-size:13px;font-weight:500;"><?= htmlspecialchars($user['username']) ?></span>
    </div>
    <form method="POST" action="logout.php" style="display:inline;">
      <button type="submit" class="btn-logout">Logout</button>
    </form>
  </div>
</nav>

<div class="main">
  <aside class="sidebar">
    <div style="padding:0 16px;margin-bottom:24px;">
      <div class="profile-card-sb">
        <div class="avatar-sb"><?= htmlspecialchars(initials($user['username'])) ?></div>
        <div class="name-sb"><?= htmlspecialchars($user['username']) ?></div>
      </div>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-label">Menu</div>
      
      <a href="<?= $user['role'] === 'admin' ? 'admin/dashboard.php' : 'dashboard.php' ?>" class="sidebar-item">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
        Dashboard
      </a>
      
      <a href="profil.php" class="sidebar-item active">
        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Profile
      </a>
    </div>
  </aside>

  <div class="content">
    <div class="two-col">

      <!-- CHANGE PASSWORD -->
      <div class="pw-card">
        <div class="pw-card-title">
          <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          Change Password
        </div>
        <div class="pw-card-sub">Update Your Acount Password. Make Sure It's Strong And Unique.</div>
        <div class="divider"></div>

        <div class="form-group">
          <label class="form-label">Current Password</label>
          <div class="form-input-wrap">
            <input type="password" class="form-input" id="currentPw" placeholder="Enter your current password" oninput="validateAll()"/>
            <button class="toggle-pw" onclick="togglePw('currentPw',this)" tabindex="-1">
              <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <div class="form-hint" id="hintCurrent"></div>
        </div>

        <div class="form-group">
          <label class="form-label">New Password</label>
          <div class="form-input-wrap">
            <input type="password" class="form-input" id="newPw" placeholder="Min. 8 characters" oninput="checkStrength();validateAll()"/>
            <button class="toggle-pw" onclick="togglePw('newPw',this)" tabindex="-1">
              <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <div id="strengthWrap" style="display:none;margin-top:4px;">
            <div class="pw-bar-row"><div class="pw-seg" id="s1"></div><div class="pw-seg" id="s2"></div><div class="pw-seg" id="s3"></div><div class="pw-seg" id="s4"></div></div>
            <div class="pw-str-label" id="strLabel"></div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Confirm New Password</label>
          <div class="form-input-wrap">
            <input type="password" class="form-input" id="confirmPw" placeholder="Re-enter new password" oninput="validateAll()"/>
            <button class="toggle-pw" onclick="togglePw('confirmPw',this)" tabindex="-1">
              <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
          <div class="form-hint" id="hintConfirm"></div>
        </div>

        <div class="btn-row">
          <button class="btn btn-gold" id="saveBtn" disabled onclick="savePassword()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            Save Password
          </button>
          <button class="btn btn-ghost" onclick="clearForm()">Clear</button>
        </div>
      </div>

      <!-- MONITORING STATS -->
      <div class="chart-card">
        <div class="chart-card-title">
          <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
          Monitoring Activity
        </div>
        <div class="chart-card-sub">Sessions Per Day — Today &amp; Last 7 Days</div>
        <div class="stat-row">
          <div class="stat-box"><div class="stat-val"><?= $today ?></div><div class="stat-lbl">Today</div></div>
          <div class="stat-box"><div class="stat-val"><?= $total ?></div><div class="stat-lbl">Total</div></div>
        </div>
        <div class="chart-wrap"><canvas id="monChart"></canvas></div>
      </div>

    </div>
  </div>
</div>

<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>
const EYE_OPEN  = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="15" height="15"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
const EYE_CLOSE = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="15" height="15"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;

function togglePw(id, btn) {
  const inp = document.getElementById(id);
  const show = inp.type === 'password';
  inp.type = show ? 'text' : 'password';
  btn.innerHTML = show ? EYE_CLOSE : EYE_OPEN;
}

function checkStrength() {
  const pw = document.getElementById('newPw').value;
  const wrap = document.getElementById('strengthWrap');
  if (!pw) { wrap.style.display='none'; return; }
  wrap.style.display='block';
  const score = [pw.length>=8, /[A-Z]/.test(pw), /[0-9]/.test(pw), /[^A-Za-z0-9]/.test(pw)].filter(Boolean).length;
  const cls = score<=1?'weak':score<=2?'medium':'strong';
  const labels = {weak:'Weak',medium:'Fair',strong:score===4?'Strong':'Good'};
  const colors = {weak:'var(--danger)',medium:'var(--warn)',strong:'var(--success)'};
  ['s1','s2','s3','s4'].forEach((id,i) => { document.getElementById(id).className='pw-seg'+(i<score?' '+cls:''); });
  const lbl = document.getElementById('strLabel');
  lbl.textContent=labels[cls]; lbl.style.color=colors[cls];
}

function validateAll() {
  const nw=document.getElementById('newPw').value, con=document.getElementById('confirmPw').value;
  const hCon=document.getElementById('hintConfirm'), inp=document.getElementById('confirmPw');
  if (con.length>0) {
    if (nw===con) { hCon.className='form-hint ok'; hCon.textContent='✓ Passwords match'; inp.className='form-input ok'; }
    else { hCon.className='form-hint error'; hCon.textContent='Passwords do not match'; inp.className='form-input error'; }
  } else { hCon.className='form-hint'; hCon.textContent=''; inp.className='form-input'; }
  document.getElementById('hintCurrent').textContent='';
  document.getElementById('saveBtn').disabled = !(document.getElementById('currentPw').value && nw.length>=8 && nw===con);
}

async function savePassword() {
  const current_password = document.getElementById('currentPw').value;
  const new_password     = document.getElementById('newPw').value;
  const btn = document.getElementById('saveBtn');
  btn.disabled=true; btn.textContent='Saving…';
  try {
    const res  = await fetch('http://localhost:5000/api/change-password', { method:'POST', headers:{'Content-Type':'application/json'}, credentials:'include', body: JSON.stringify({current_password, new_password}) });
    const data = await res.json();
    if (data.success) { showToast('success','✅ Password Changed Successfully'); clearForm(); }
    else { showToast('error','❌ '+data.message); document.getElementById('currentPw').className='form-input error'; document.getElementById('hintCurrent').className='form-hint error'; document.getElementById('hintCurrent').textContent=data.message; }
  } catch(e) { showToast('error','❌ Connection error'); }
  finally { validateAll(); }
}

function clearForm() {
  ['currentPw','newPw','confirmPw'].forEach(id => { const el=document.getElementById(id); el.value=''; el.className='form-input'; el.type='password'; });
  document.querySelectorAll('.toggle-pw').forEach(b=>b.innerHTML=EYE_OPEN);
  ['hintCurrent','hintConfirm'].forEach(id=>{ document.getElementById(id).textContent=''; document.getElementById(id).className='form-hint'; });
  document.getElementById('strengthWrap').style.display='none';
  document.getElementById('saveBtn').disabled=true;
}

let toastTimer;
function showToast(type,msg){const el=document.getElementById('toast');document.getElementById('toastMsg').textContent=msg;el.className='toast show '+type;clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.className='toast',3200);}

// CHART
const perDayData = <?= json_encode($per_day) ?>;
const last7 = [];
for (let i=6;i>=0;i--) {
  const d=new Date(); d.setDate(d.getDate()-i);
  const key=d.toISOString().slice(0,10);
  const found=perDayData.find(r=>r.day===key);
  last7.push({label:i===0?'Today':d.toLocaleDateString('en',{weekday:'short'}),cnt:found?found.cnt:0});
}
new Chart(document.getElementById('monChart').getContext('2d'),{
  type:'bar',
  data:{labels:last7.map(r=>r.label),datasets:[{data:last7.map(r=>r.cnt),backgroundColor:last7.map((_,i)=>i===6?'rgba(201,162,39,0.9)':'rgba(201,162,39,0.25)'),borderColor:last7.map((_,i)=>i===6?'#c9a227':'rgba(201,162,39,0.4)'),borderWidth:1,borderRadius:5}]},
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{backgroundColor:'#1e1e1e',borderColor:'#2a2a2a',borderWidth:1,titleColor:'#888',bodyColor:'#f0ece4',callbacks:{label:c=>` ${c.parsed.y} sessions`}}},scales:{x:{grid:{display:false},ticks:{color:'#555',font:{size:11,family:'Inter'}},border:{display:false}},y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#555',font:{size:11,family:'Inter'},stepSize:2},border:{display:false},beginAtZero:true}}}
});
</script>
</body>
</html>