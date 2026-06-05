<?php
ob_start();
require_once 'config.php';

// Redirect kalau sudah login
$user = check_auth();
if ($user) {
    header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'dashboard.php'));
    exit;
}

$show_success = false;
$redirect = 'dashboard.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $res = api_request('POST', '/api/login', [
            'username' => $username,
            'password' => $password,
        ], false);

        if ($res['success'] ?? false) {
            $role = $res['user']['role'] ?? $res['role'] ?? '';
            $redirect = ($role === 'admin') ? 'admin/dashboard.php' : 'dashboard.php';
            $show_success = true;
        } else {
            $error = $res['message'] ?? $res['error'] ?? 'Login gagal. Coba lagi.';
            error_log('[DrivingAssist] Login failed. res=' . json_encode($res));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DrivingAssist – Login</title>
  <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { min-height: 100vh; background: #000; display: flex; font-family: 'Inter', sans-serif; }

    .left {
      width: 50%; min-height: 100vh;
      background: radial-gradient(ellipse at 30% 60%, #5a3a00 0%, #1a1000 45%, #000 100%);
      padding: 36px 44px 60px; display: flex; flex-direction: column; justify-content: space-between;
    }
    .logo { display: flex; align-items: center; gap: 14px; }
    .logo-icon { width: 54px; height: 54px; background: #c9a227; border-radius: 13px; display: flex; align-items: center; justify-content: center; }
    .logo-name { font-size: 22px; font-weight: 400; color: #fff; letter-spacing: 0.01em; }
    .headline-main  { font-family: 'EB Garamond', serif; font-size: clamp(52px, 5.5vw, 78px); font-weight: 400; color: #fff;     line-height: 1.05; }
    .headline-accent{ font-family: 'EB Garamond', serif; font-size: clamp(52px, 5.5vw, 78px); font-weight: 400; color: #c9a227; line-height: 1.05; }
    .description { font-size: 15px; font-weight: 300; color: #a09070; line-height: 1.6; max-width: 380px; }

    .right { width: 50%; min-height: 100vh; background: #060606; display: flex; align-items: center; justify-content: center; padding: 60px 48px; }
    .form-box { width: 100%; max-width: 380px; }
    .form-title { font-family: 'EB Garamond', serif; font-size: clamp(48px, 4.5vw, 64px); font-weight: 400; color: #fff; letter-spacing: -0.01em; margin-bottom: 36px; }

    .field { margin-bottom: 20px; }
    .field label { display: block; font-size: 13.5px; color: #d4cfc6; margin-bottom: 9px; }
    .field input {
      width: 100%; padding: 15px 16px; background: #161616; border: 1px solid #2a2a2a;
      border-radius: 10px; color: #f0ece4; font-size: 15px; font-family: 'Inter', sans-serif;
      outline: none; transition: border-color 0.2s;
    }
    .field input:focus { background: #1c1c1c; border-color: #3a3a3a; }
    .field input::placeholder { color: transparent; }

    .alert-error {
      background: rgba(224,82,82,0.1); border: 1px solid rgba(224,82,82,0.35);
      color: #e05252; padding: 12px 16px; border-radius: 10px; font-size: 13px;
      margin-bottom: 20px; display: flex; align-items: center; gap: 8px;
    }

    .btn-login {
      display: block; width: 100%; padding: 17px; margin-top: 32px;
      background: #c9a227; border: none; border-radius: 10px; color: #1c1200;
      font-size: 17px; font-family: 'EB Garamond', serif; font-weight: 500;
      letter-spacing: 0.03em; cursor: pointer; transition: background 0.2s;
    }
    .btn-login:hover { background: #d6ae30; }
    .btn-login:disabled { background: #7a6020; cursor: not-allowed; }

    .spinner { display: none; width: 16px; height: 16px; border: 2px solid rgba(28,18,0,0.3); border-top-color: #1c1200; border-radius: 50%; animation: spin 0.6s linear infinite; margin: 0 auto; }
    @keyframes spin { to { transform: rotate(360deg); } }

    .signup-row { margin-top: 18px; text-align: center; font-size: 13px; color: #777; }
    .signup-row a { color: #c9a227; text-decoration: none; }
    .signup-row a:hover { text-decoration: underline; }
  </style>
</head>
<body>
  <!-- LEFT -->
  <div class="left">
    <div class="logo">
      <div class="logo-icon">
        <img src="shield.png" alt="logo" width="40" height="40"/>
      </div>
      <span class="logo-name">DrivingAssist</span>
    </div>
    <div>
      <div class="headline-main">Smarter</div>
      <div class="headline-main">Driving</div>
      <div class="headline-accent">Start</div>
      <div class="headline-accent">Here</div>
    </div>
    <p class="description">
      An intelligent driver assistance platform<br>
      that tracks attention levels and provides<br>
      instant safety notifications.
    </p>
  </div>

  <!-- RIGHT -->
  <div class="right">
    <div class="form-box">
      <div class="form-title">Login</div>

      <?php if ($error): ?>
      <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" id="loginForm">
        <div class="field">
          <label for="username">Username</label>
          <input type="text" id="username" name="username"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 autocomplete="username" required/>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" autocomplete="current-password" required/>
        </div>
        <button type="submit" class="btn-login" id="submitBtn">Login</button>
      </form>

      <p class="signup-row">Don't Have An Account? <a href="register.php">Create Account</a></p>
    </div>
  </div>

  <!-- SUCCESS POPUP -->
  <div id="successOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.7);z-index:999;align-items:center;justify-content:center;">
    <div style="background:#0f0f0f;border:1px solid #2a2a2a;border-radius:16px;padding:36px 40px;max-width:360px;width:90%;text-align:center;animation:popIn 0.3s cubic-bezier(0.34,1.56,0.64,1);">
      <div style="width:56px;height:56px;background:rgba(201,162,39,0.12);border:1px solid rgba(201,162,39,0.3);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#c9a227" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <div style="font-family:'EB Garamond',serif;font-size:26px;color:#f0ece4;margin-bottom:10px;">Login Successful!</div>
      <div style="font-size:13px;color:#888;line-height:1.6;">Redirecting To Your Dashboard...</div>
      <div style="margin-top:20px;width:100%;height:3px;background:#1e1e1e;border-radius:2px;overflow:hidden;">
        <div id="progressBar" style="height:100%;background:#c9a227;width:0%;transition:width 1.5s linear;border-radius:2px;"></div>
      </div>
    </div>
  </div>

  <style>
    @keyframes popIn { from { transform: scale(0.85); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  </style>

  <script>
    <?php if ($show_success): ?>
    window.addEventListener('load', function() {
      const overlay = document.getElementById('successOverlay');
      overlay.style.display = 'flex';
      setTimeout(() => document.getElementById('progressBar').style.width = '100%', 50);
      setTimeout(() => window.location.href = '<?= $redirect ?>', 1600);
    });
    <?php endif; ?>

    document.getElementById('loginForm').addEventListener('submit', function() {
      const btn = document.getElementById('submitBtn');
      btn.disabled = true;
      btn.textContent = 'Logging in…';
    });
  </script>
</body>
</html>