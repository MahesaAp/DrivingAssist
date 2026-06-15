from flask import Flask, request, jsonify, session, Response
from flask_cors import CORS
import mysql.connector
import bcrypt
import os
import logging
import threading
import cv2
import numpy as np
from ultralytics import YOLO
from datetime import datetime, timedelta
from functools import wraps
from dotenv import load_dotenv

load_dotenv()  # baca file .env otomatis

# ── YOLO STREAMING STATE ──────────────────────────────────────────────────
_yolo_model   = None
_yolo_lock    = threading.Lock()
_camera       = None
_stream_active = False
_stream_lock  = threading.Lock()

_last_detections = {}   # shared state untuk /api/stream/status

# Throttle terminal log alert: hanya cetak jika status berubah atau >5 detik
_last_logged_alert_status = None
_last_logged_alert_time   = 0
ALERT_LOG_INTERVAL        = 5  # detik
_alert_counter            = 0  # nomor urut alert

# ── REGISTER RATE LIMIT ───────────────────────────────────────────────────
# { ip: [timestamp, timestamp, ...] }
_register_attempts = {}
REGISTER_LIMIT     = 3    # max register per IP
REGISTER_WINDOW    = 60   # dalam detik


DANGER_RATIO    = 0.55
ATTENTION_RATIO = 0.25
MODEL_PATH      = os.path.join(os.path.dirname(__file__), 'yolov8n.pt')

def get_yolo():
    global _yolo_model
    with _yolo_lock:
        if _yolo_model is None:
            _yolo_model = YOLO(MODEL_PATH)
    return _yolo_model

def estimate_dist(bbox_h, frame_h):
    ratio = bbox_h / frame_h if frame_h > 0 else 0
    if ratio >= DANGER_RATIO:
        dist = max(0.3, round(0.3 + (1 - ratio) * 1.2, 1))
        return 'danger', dist
    elif ratio >= ATTENTION_RATIO:
        dist = round(1.0 + (DANGER_RATIO - ratio) / (DANGER_RATIO - ATTENTION_RATIO), 1)
        return 'attention', max(1.0, min(dist, 1.9))
    else:
        dist = round(2.0 + (ATTENTION_RATIO - ratio) / ATTENTION_RATIO * 3.0, 1)
        return 'safe', min(dist, 10.0)

STATUS_COLOR = {
    'danger':    (0,   0,   255),
    'attention': (0,   165, 255),
    'safe':      (0,   200, 0),
}

def generate_frames(user_id, username):
    """Generator: baca frame kamera, jalankan YOLO, yield MJPEG."""
    global _camera, _stream_active
    model = get_yolo()
    cap   = cv2.VideoCapture(0)
    cap.set(cv2.CAP_PROP_FRAME_WIDTH,  640)
    cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 480)

    with _stream_lock:
        _camera        = cap
        _stream_active = True

    try:
        while True:
            with _stream_lock:
                if not _stream_active:
                    break
            ok, frame = cap.read()
            if not ok:
                break

            fh, fw = frame.shape[:2]
            results = model(frame, verbose=False, conf=0.45, classes=[0])

            # Update shared status untuk polling UI
            persons_info  = []
            worst_status  = 'idle'
            closest_dist  = 99.0
            for box in results[0].boxes:
                x1, y1, x2, y2 = map(int, box.xyxy[0])
                bh = y2 - y1
                st, dist = estimate_dist(bh, fh)
                persons_info.append({'dist': dist, 'status': st})
                if dist < closest_dist:
                    closest_dist = dist
                if st == 'danger':
                    worst_status = 'danger'
                elif st == 'attention' and worst_status != 'danger':
                    worst_status = 'attention'
                elif worst_status == 'idle':
                    worst_status = 'safe'
            _last_detections['persons']      = persons_info
            _last_detections['worst_status'] = worst_status
            _last_detections['closest_dist'] = closest_dist

            for box in results[0].boxes:
                x1, y1, x2, y2 = map(int, box.xyxy[0])
                conf  = float(box.conf[0])
                bh    = y2 - y1
                status, dist = estimate_dist(bh, fh)
                color = STATUS_COLOR[status]

                # Bounding box
                cv2.rectangle(frame, (x1, y1), (x2, y2), color, 2)

                # Corner accents
                cs = 12
                for (px, py, dx, dy) in [(x1,y1,1,1),(x2,y1,-1,1),(x1,y2,1,-1),(x2,y2,-1,-1)]:
                    cv2.line(frame, (px, py), (px + dx*cs, py), color, 3)
                    cv2.line(frame, (px, py), (px, py + dy*cs), color, 3)

                # Label background + text
                label = f"Object  {dist:.1f}m  {int(conf*100)}%"
                (lw, lh), _ = cv2.getTextSize(label, cv2.FONT_HERSHEY_SIMPLEX, 0.5, 1)
                ly = max(y1 - 6, lh + 4)
                cv2.rectangle(frame, (x1, ly - lh - 4), (x1 + lw + 8, ly + 2), color, -1)
                cv2.putText(frame, label, (x1 + 4, ly - 2),
                            cv2.FONT_HERSHEY_SIMPLEX, 0.5, (255, 255, 255), 1, cv2.LINE_AA)

            # Encode ke JPEG dan yield
            _, buf = cv2.imencode('.jpg', frame, [cv2.IMWRITE_JPEG_QUALITY, 80])
            yield (b'--frame\r\nContent-Type: image/jpeg\r\n\r\n'
                   + buf.tobytes() + b'\r\n')
    finally:
        cap.release()
        with _stream_lock:
            _camera        = None
            _stream_active = False

# ── SUPPRESS DEFAULT WERKZEUG LOGS ───────────────────────────────────────
log = logging.getLogger('werkzeug')
log.setLevel(logging.ERROR)

def clog(username, category, status='', alert_num=None):
    """Custom log format: 1 | 04 Jun 2026 | 20:15:06 | Mahesa | Monitoring | Danger!"""
    now  = datetime.now()
    date = now.strftime('%d %b %Y')
    time = now.strftime('%H:%M:%S')
    stat = f" | {status}" if status else ""
    num  = f"{alert_num} | " if alert_num is not None else ""
    print(f"{num}{date} | {time} | {username} | {category}{stat}", flush=True)

def alog(username, action):
    """Admin audit log: 05 Jun 2026 | 08:04:27 | Admin | Action"""
    now  = datetime.now()
    date = now.strftime('%d %b %Y')
    time = now.strftime('%H:%M:%S')
    print(f"{date} | {time} | {username} | {action}", flush=True)

def get_ip():
    """Ambil IP asli client, support proxy."""""
    return (request.headers.get('X-Forwarded-For', '').split(',')[0].strip()
            or request.remote_addr or 'unknown')

def check_register_rate(ip):
    """
    Return (allowed, attempts_count).
    Hapus timestamp yang sudah di luar window, lalu cek limit.
    """
    import time as _time
    now = _time.time()
    global _register_attempts
    timestamps = _register_attempts.get(ip, [])
    # Buang yang sudah expired
    timestamps = [t for t in timestamps if now - t < REGISTER_WINDOW]
    _register_attempts[ip] = timestamps
    return len(timestamps) < REGISTER_LIMIT, len(timestamps)

app = Flask(__name__)
app.secret_key = os.environ.get('SECRET_KEY')
if not app.secret_key:
    raise RuntimeError('SECRET_KEY tidak ditemukan! Pastikan file .env sudah ada.')
app.permanent_session_lifetime = timedelta(hours=8)
CORS(app, supports_credentials=True, origins=['http://localhost', 'http://127.0.0.1'])

# ── DATABASE CONNECTION ───────────────────────────────────────────────────
def get_db():
    return mysql.connector.connect(
        host=os.environ.get('DB_HOST', 'localhost'),
        user=os.environ.get('DB_USER', 'root'),
        password=os.environ.get('DB_PASS', ''),
        database=os.environ.get('DB_NAME', 'drivingassist')
    )

# ── AUTH DECORATOR ────────────────────────────────────────────────────────
def login_required(f):
    @wraps(f)
    def decorated(*args, **kwargs):
        if 'user_id' not in session:
            return jsonify({'success': False, 'message': 'Unauthorized'}), 401
        return f(*args, **kwargs)
    return decorated

def admin_required(f):
    @wraps(f)
    def decorated(*args, **kwargs):
        if 'user_id' not in session:
            return jsonify({'success': False, 'message': 'Unauthorized'}), 401
        if session.get('role') != 'admin':
            return jsonify({'success': False, 'message': 'Admin only'}), 403
        return f(*args, **kwargs)
    return decorated


# ══════════════════════════════════════════════════════════════
# AUTH ROUTES
# ══════════════════════════════════════════════════════════════

@app.route('/api/register', methods=['POST'])
def register():
    import time as _time
    global _register_attempts

    ip = get_ip()
    allowed, attempts = check_register_rate(ip)

    if not allowed:
        now  = datetime.now()
        date = now.strftime('%d %b %Y')
        time = now.strftime('%H:%M:%S')
        print(f"{date} | {time} | unknown | Register | ⚠ RATE LIMITED (IP: {ip}) — {attempts} attempts in {REGISTER_WINDOW}s", flush=True)
        return jsonify({'success': False, 'message': 'Too Many Registration Attempts. Try Again In 1 Minute!'}), 429

    data = request.get_json()
    email    = data.get('email', '').strip()
    username = data.get('username', '').strip()
    password = data.get('password', '')

    if not email or not username or not password:
        return jsonify({'success': False, 'message': 'Semua field wajib diisi'}), 400
    if len(password) < 6:
        return jsonify({'success': False, 'message': 'Password minimal 6 karakter'}), 400

    db = get_db()
    cur = db.cursor(dictionary=True)
    try:
        cur.execute("SELECT id FROM users WHERE email=%s OR username=%s", (email, username))
        if cur.fetchone():
            return jsonify({'success': False, 'message': 'Email atau username sudah dipakai'}), 409

        hashed = bcrypt.hashpw(password.encode(), bcrypt.gensalt()).decode()
        cur.execute(
            "INSERT INTO users (email, username, password, role) VALUES (%s, %s, %s, 'user')",
            (email, username, hashed)
        )
        db.commit()

        # Catat attempt dan log sukses
        _register_attempts.setdefault(ip, []).append(_time.time())
        clog(username, 'Register', f'Account Created (IP: {ip})')
        return jsonify({'success': True, 'message': 'Akun berhasil dibuat'})
    finally:
        cur.close()
        db.close()


@app.route('/api/login', methods=['POST'])
def login():
    data = request.get_json()
    username = data.get('username', '').strip()
    password = data.get('password', '')

    if not username or not password:
        return jsonify({'success': False, 'message': 'Username dan password wajib diisi'}), 400

    db = get_db()
    cur = db.cursor(dictionary=True)
    try:
        cur.execute("SELECT * FROM users WHERE username=%s", (username,))
        user = cur.fetchone()
        if not user or not bcrypt.checkpw(password.encode(), user['password'].encode()):
            clog(username, 'Login', 'Failed')
            return jsonify({'success': False, 'message': 'Username atau password salah'}), 401

        session.permanent = True
        session['user_id'] = user['id']
        session['username'] = user['username']
        session['role']     = user['role']

        session['_logged'] = True
        # Update status user jadi active di DB
        cur.execute("UPDATE users SET status='active' WHERE id=%s", (user['id'],))
        db.commit()
        if user['role'] == 'admin':
            print(f"\n── Admin Session ────────────────────────────────", flush=True)
            alog(user['username'], 'Login Success')
        else:
            print(f"\n── User Session ─────────────────────────────────", flush=True)
            clog(user['username'], 'User', 'Login Success')
        return jsonify({
            'success': True,
            'user': {
                'id':       user['id'],
                'username': user['username'],
                'email':    user['email'],
                'role':     user['role'],
            }
        })
    finally:
        cur.close()
        db.close()


@app.route('/api/logout', methods=['POST'])
def logout():
    username   = session.get('username', '-')
    uid        = session.get('user_id')
    role       = session.get('role', 'user')
    role_label = 'Admin' if role == 'admin' else 'User'
    if uid:
        try:
            db = get_db()
            cur = db.cursor()
            cur.execute("UPDATE users SET status='inactive' WHERE id=%s", (uid,))
            db.commit()
            cur.close()
            db.close()
        except Exception:
            pass
    session.clear()
    if role == 'admin':
        alog(username, 'Logout')
    else:
        clog(username, 'User', 'Logout')
    return jsonify({'success': True, 'message': 'Logout berhasil'})


@app.route('/api/me', methods=['GET'])
@login_required
def me():
    db = get_db()
    cur = db.cursor(dictionary=True)
    try:
        cur.execute("SELECT id, email, username, role, created_at FROM users WHERE id=%s", (session['user_id'],))
        user = cur.fetchone()
        if not user:
            return jsonify({'success': False, 'message': 'User tidak ditemukan'}), 404
        if user.get('created_at'):
            user['created_at'] = user['created_at'].strftime('%d %b %Y')
        # Log sesi yang di-restore (buka web langsung tanpa lewat /api/login)
        if not session.get('_logged'):
            session['_logged'] = True
            cur.execute("UPDATE users SET status='active' WHERE id=%s", (user['id'],))
            db.commit()
            if user['role'] == 'admin':
                print(f"\n── Admin Session ────────────────────────────────", flush=True)
                alog(user['username'], 'Login Success (Session Restored)')
            else:
                print(f"\n── User Session ─────────────────────────────────", flush=True)
                clog(user['username'], 'User', 'Login Success (Session Restored)')
        return jsonify({'success': True, 'user': user})
    finally:
        cur.close()
        db.close()


# ══════════════════════════════════════════════════════════════
# PASSWORD CHANGE
# ══════════════════════════════════════════════════════════════

@app.route('/api/change-password', methods=['POST'])
@login_required
def change_password():
    data = request.get_json()
    current_pw = data.get('current_password', '')
    new_pw     = data.get('new_password', '')

    if not current_pw or not new_pw:
        return jsonify({'success': False, 'message': 'Semua field wajib diisi'}), 400
    if len(new_pw) < 8:
        return jsonify({'success': False, 'message': 'Password baru minimal 8 karakter'}), 400

    db = get_db()
    cur = db.cursor(dictionary=True)
    try:
        cur.execute("SELECT password FROM users WHERE id=%s", (session['user_id'],))
        user = cur.fetchone()
        if not bcrypt.checkpw(current_pw.encode(), user['password'].encode()):
            return jsonify({'success': False, 'message': 'Current Password is Incorrect'}), 400

        hashed = bcrypt.hashpw(new_pw.encode(), bcrypt.gensalt()).decode()
        cur.execute("UPDATE users SET password=%s WHERE id=%s", (hashed, session['user_id']))
        db.commit()
        clog(session.get('username', '-'), 'User', 'Password Changed')
        return jsonify({'success': True, 'message': 'Password Changed Successfully'})
    finally:
        cur.close()
        db.close()


# ══════════════════════════════════════════════════════════════
# ADMIN – ACTIVITY TRACKER
# ══════════════════════════════════════════════════════════════

VALID_ADMIN_PAGES = {
    'overview':   'Opened Overview',
    'users':      'Opened Users Manage',
    'monitoring': 'Opened Monitoring',
    'alerts':     'Opened Alert Log',
}

@app.route('/api/admin/activity', methods=['POST'])
@admin_required
def admin_activity():
    """Dipanggil dari JS dashboard admin saat pindah panel."""
    data   = request.get_json()
    page   = data.get('page', '')
    label  = VALID_ADMIN_PAGES.get(page)
    if not label:
        return jsonify({'success': False, 'message': 'Invalid page'}), 400
    alog(session.get('username', '-'), label)
    return jsonify({'success': True})


# ══════════════════════════════════════════════════════════════
# ADMIN – USERS MANAGE
# ══════════════════════════════════════════════════════════════

@app.route('/api/admin/users', methods=['GET'])
@admin_required
def admin_get_users():
    db = get_db()
    cur = db.cursor(dictionary=True)
    try:
        cur.execute(
            "SELECT u.id, u.username, u.email, u.status, u.role, "
            "u.created_at AS joined_raw, "
            "COUNT(DISTINCT ms.id) AS sessions, "
            "LEFT(UPPER(u.username), 2) AS initials "
            "FROM users u "
            "LEFT JOIN monitoring_sessions ms ON ms.user_id = u.id "
            "WHERE u.role = 'user' "
            "GROUP BY u.id "
            "ORDER BY u.created_at DESC"
        )
        users = cur.fetchall()

        for u in users:
            # Format tanggal di Python, bukan di SQL
            if u.get('joined_raw'):
                u['joined'] = u['joined_raw'].strftime('%d %b %Y')
            else:
                u['joined'] = '-'
            del u['joined_raw']

            cur.execute(
                "SELECT al.type, al.message AS msg, "
                "al.created_at AS ts_raw "
                "FROM alert_logs al "
                "WHERE al.user_id = %s "
                "ORDER BY al.created_at DESC "
                "LIMIT 50",
                (u['id'],)
            )
            alerts = cur.fetchall()
            for a in alerts:
                if a.get('ts_raw'):
                    a['time'] = a['ts_raw'].strftime('%H:%M:%S')
                    a['date'] = a['ts_raw'].strftime('%d %b')
                else:
                    a['time'] = '-'
                    a['date'] = '-'
                del a['ts_raw']
            u['alerts'] = alerts

        return jsonify({'success': True, 'users': users})
    finally:
        cur.close()
        db.close()


@app.route('/api/admin/users/<int:uid>', methods=['DELETE'])
@admin_required
def admin_delete_user(uid):
    db = get_db()
    cur = db.cursor()
    try:
        cur.execute("DELETE FROM alert_logs WHERE user_id=%s", (uid,))
        cur.execute("DELETE FROM monitoring_sessions WHERE user_id=%s", (uid,))
        cur.execute("SELECT username FROM users WHERE id=%s AND role='user'", (uid,))
        target = cur.fetchone()
        if not target:
            return jsonify({'success': False, 'message': 'User tidak ditemukan'}), 404
        cur.execute("DELETE FROM users WHERE id=%s AND role='user'", (uid,))
        db.commit()
        alog(session.get('username', '-'), f'Delete User: {target[0]}')
        return jsonify({'success': True, 'message': 'User berhasil dihapus'})
    finally:
        cur.close()
        db.close()


@app.route('/api/admin/users/<int:uid>/reset-password', methods=['POST'])
@admin_required
def admin_reset_password(uid):
    data = request.get_json() or {}
    new_password = data.get('new_password', '').strip()
    if len(new_password) < 8:
        return jsonify({'success': False, 'message': 'Password minimal 8 karakter'}), 400
    db = get_db()
    cur = db.cursor()
    try:
        cur.execute("SELECT username FROM users WHERE id=%s AND role='user'", (uid,))
        target = cur.fetchone()
        if not target:
            return jsonify({'success': False, 'message': 'User tidak ditemukan'}), 404
        hashed = bcrypt.hashpw(new_password.encode(), bcrypt.gensalt()).decode()
        cur.execute("UPDATE users SET password=%s WHERE id=%s", (hashed, uid))
        db.commit()
        alog(session.get('username', '-'), f'Reset Password: {target[0]}')
        return jsonify({'success': True, 'message': 'Password Reset Successfully'})
    finally:
        cur.close()
        db.close()


# ══════════════════════════════════════════════════════════════
# ADMIN – STATS & CHARTS
# ══════════════════════════════════════════════════════════════

# Track apakah admin sudah di-log view dashboard di sesi ini
_admin_dashboard_logged = set()

@app.route('/api/admin/stats', methods=['GET'])
@admin_required
def admin_stats():
    global _admin_dashboard_logged
    uid = session.get('user_id')
    if uid not in _admin_dashboard_logged:
        _admin_dashboard_logged.add(uid)
        alog(session.get('username', '-'), 'Opened Overview')
    db = get_db()
    cur = db.cursor(dictionary=True)
    try:
        cur.execute("SELECT COUNT(*) AS total FROM users WHERE role='user'")
        total_users = cur.fetchone()['total']

        cur.execute("SELECT COUNT(*) AS total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active FROM users WHERE role='user'")
        row = cur.fetchone()
        active_users = row['active'] or 0

        cur.execute("SELECT COUNT(*) AS total FROM monitoring_sessions")
        total_sessions = cur.fetchone()['total']

        cur.execute("SELECT COUNT(*) AS total FROM alert_logs")
        total_alerts = cur.fetchone()['total']

        # sessions per day – last 7 days
        cur.execute("""
            SELECT DATE(created_at) AS day, COUNT(*) AS cnt
            FROM monitoring_sessions
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY day ORDER BY day
        """)
        sessions_per_day = [{'day': str(r['day']), 'cnt': r['cnt']} for r in cur.fetchall()]

        # alert distribution
        cur.execute("SELECT type, COUNT(*) AS cnt FROM alert_logs GROUP BY type")
        alert_dist = {r['type']: r['cnt'] for r in cur.fetchall()}

        # alerts per day – last 7 days
        cur.execute("""
            SELECT DATE(created_at) AS day, type, COUNT(*) AS cnt
            FROM alert_logs
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY day, type ORDER BY day
        """)
        alerts_per_day = cur.fetchall()

        return jsonify({
            'success': True,
            'stats': {
                'total_users':    total_users,
                'active_users':   active_users,
                'total_sessions': total_sessions,
                'total_alerts':   total_alerts,
            },
            'sessions_per_day': sessions_per_day,
            'alert_dist':       alert_dist,
            'alerts_per_day':   [{'day': str(r['day']), 'type': r['type'], 'cnt': r['cnt']} for r in alerts_per_day],
        })
    finally:
        cur.close()
        db.close()


# ══════════════════════════════════════════════════════════════
# USER – MONITORING (profil page)
# ══════════════════════════════════════════════════════════════

@app.route('/api/monitoring/my-stats', methods=['GET'])
@login_required
def my_monitoring_stats():
    db = get_db()
    cur = db.cursor(dictionary=True)
    uid = session['user_id']
    try:
        cur.execute("""
            SELECT DATE(created_at) AS day, COUNT(*) AS cnt
            FROM monitoring_sessions
            WHERE user_id=%s AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY day ORDER BY day
        """, (uid,))
        per_day = [{'day': str(r['day']), 'cnt': r['cnt']} for r in cur.fetchall()]

        cur.execute("SELECT COUNT(*) AS total FROM monitoring_sessions WHERE user_id=%s", (uid,))
        total = cur.fetchone()['total']

        cur.execute("SELECT COUNT(*) AS today FROM monitoring_sessions WHERE user_id=%s AND DATE(created_at)=CURDATE()", (uid,))
        today = cur.fetchone()['today']

        return jsonify({
            'success': True,
            'per_day': per_day,
            'total':   total,
            'today':   today,
        })
    finally:
        cur.close()
        db.close()




# ══════════════════════════════════════════════════════════════
# MONITORING – INSERT SESSION & ALERT (dipanggil dari monitor.py)
# ══════════════════════════════════════════════════════════════

@app.route('/api/monitoring/session', methods=['POST'])
@login_required
def insert_session():
    """Insert satu monitoring session dengan start_time = NOW()."""
    db = get_db()
    cur = db.cursor()
    try:
        cur.execute(
            "INSERT INTO monitoring_sessions (user_id, start_time) VALUES (%s, NOW())",
            (session['user_id'],)
        )
        db.commit()
        sid = cur.lastrowid
        global _alert_counter, _last_logged_alert_status, _last_logged_alert_time
        _alert_counter            = 0   # reset nomor urut tiap sesi baru
        _last_logged_alert_status = None
        _last_logged_alert_time   = 0
        print(f"\n── Session  {sid} ─────────────────────────────────", flush=True)
        clog(session.get('username', '-'), 'Monitoring', 'Session Started')
        return jsonify({'success': True, 'session_id': sid})
    finally:
        cur.close()
        db.close()



@app.route('/api/monitoring/duration', methods=['POST'])
@login_required
def insert_duration():
    """Terima durasi (detik) dari frontend dan simpan ke monitoring_sessions."""
    data = request.get_json()
    session_id = data.get('session_id')
    duration   = data.get('duration')

    if not session_id or duration is None:
        return jsonify({'success': False, 'message': 'session_id dan duration wajib diisi'}), 400

    db = get_db()
    cur = db.cursor()
    try:
        cur.execute(
            """UPDATE monitoring_sessions
               SET end_time   = NOW(),
                   duration_s = %s
               WHERE id = %s AND user_id = %s""",
            (int(duration), session_id, session['user_id'])
        )
        db.commit()
        clog(session.get('username', '-'), 'Monitoring', f"Duration {int(duration)}s")
        return jsonify({'success': True, 'duration_s': int(duration)})
    finally:
        cur.close()
        db.close()


@app.route('/api/monitoring/alert', methods=['POST'])
@login_required
def insert_alert():
    """Insert alert log. Body: {type, message}"""
    data = request.get_json()
    alert_type = data.get('type', '')
    message    = data.get('message', '')

    if alert_type not in ('safe', 'attention', 'danger'):
        return jsonify({'success': False, 'message': 'Invalid alert type'}), 400

    import time as _time
    global _last_logged_alert_status, _last_logged_alert_time, _alert_counter
    now_ts = _time.time()

    # Throttle: tolak insert jika status sama dan belum lewat ALERT_LOG_INTERVAL
    # Ini memastikan DB dan terminal log SINKRON dengan UI alert log
    if (alert_type == _last_logged_alert_status and
            now_ts - _last_logged_alert_time < ALERT_LOG_INTERVAL):
        return jsonify({'success': False, 'throttled': True})

    db = get_db()
    cur = db.cursor()
    try:
        cur.execute(
            "INSERT INTO alert_logs (user_id, type, message) VALUES (%s, %s, %s)",
            (session['user_id'], alert_type, message)
        )
        db.commit()

        _alert_counter += 1
        status_label = {'safe': 'Safe', 'attention': 'Attention!', 'danger': 'Danger!'}.get(alert_type, alert_type)
        clog(session.get('username', '-'), 'Monitoring', status_label, alert_num=_alert_counter)
        _last_logged_alert_status = alert_type
        _last_logged_alert_time   = now_ts

        return jsonify({'success': True})
    finally:
        cur.close()
        db.close()

# ══════════════════════════════════════════════════════════════
# YOLO VIDEO STREAM
# ══════════════════════════════════════════════════════════════

@app.route('/video_feed')
def video_feed():
    """MJPEG stream dengan overlay YOLOv8."""
    uid      = session.get('user_id')
    username = session.get('username', '-')
    return Response(
        generate_frames(uid, username),
        mimetype='multipart/x-mixed-replace; boundary=frame'
    )


@app.route('/api/stream/status', methods=['GET'])
@login_required
def stream_status():
    """Return deteksi terakhir untuk update UI dashboard."""
    return jsonify({
        'success': True,
        'persons': _last_detections.get('persons', []),
        'worst_status': _last_detections.get('worst_status', 'idle'),
        'closest_dist': _last_detections.get('closest_dist', 99),
    })


@app.route('/api/stream/stop', methods=['POST'])
@login_required
def stop_stream():
    """Hentikan stream kamera dari sisi server."""
    global _stream_active, _last_detections
    with _stream_lock:
        _stream_active = False
    _last_detections = {'persons': [], 'worst_status': 'idle', 'closest_dist': 99}
    return jsonify({'success': True})


if __name__ == '__main__':
    app.run(debug=False, port=5000, threaded=True)