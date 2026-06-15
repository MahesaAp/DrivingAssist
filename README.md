# 🚗 DrivingAssist — Sistem Monitoring Jarak Objek Berbasis YOLOv8

Aplikasi web untuk mendeteksi jarak objek/orang di depan kendaraan secara real-time menggunakan kamera dan model YOLOv8. Dibangun sebagai proyek PBL (Project Based Learning).

---

## 🏗️ Arsitektur

```
┌─────────────────┐        HTTP/API        ┌──────────────────────┐
│   Frontend PHP  │ ──────────────────────▶ │  Backend Flask (Py)  │
│  (XAMPP/Apache) │ ◀────────────────────── │  Port 5000           │
└─────────────────┘                         └──────────┬───────────┘
                                                       │
                                            ┌──────────▼───────────┐
                                            │  YOLOv8 + OpenCV     │
                                            │  (Webcam Stream)     │
                                            └──────────────────────┘
```

- **Frontend**: PHP (login, dashboard, profil, admin)
- **Backend**: Python Flask (REST API, session, YOLO stream)
- **Database**: MySQL
- **AI Model**: YOLOv8n untuk deteksi person + estimasi jarak

---

## ⚙️ Cara Setup

### 1. Clone repo
```bash
git clone https://github.com/MahesaAp/DrivingAssist-PBL.git
cd DrivingAssist-PBL
```

### 2. Setup environment Python
```bash
python -m venv venv
venv\Scripts\activate        # Windows
# source venv/bin/activate   # Linux/Mac

pip install -r requirements.txt
```

### 3. Download model YOLO
Download `yolov8n.pt` dan letakkan di root folder proyek:
```
https://github.com/ultralytics/assets/releases/download/v8.2.0/yolov8n.pt
```

### 4. Setup database
```bash
# Buat database dulu di phpMyAdmin atau MySQL CLI
mysql -u root -p -e "CREATE DATABASE drivingassist;"

# Import schema
mysql -u root -p drivingassist < drivingassist_schema.sql
```

### 5. Konfigurasi environment
```bash
cp env.example .env
# Edit .env sesuai konfigurasi lokal kamu
```

Isi `.env`:
```
SECRET_KEY=ganti_dengan_string_acak_panjang
DB_HOST=localhost
DB_USER=root
DB_PASS=password_mysql_kamu
DB_NAME=drivingassist
```

### 6. Jalankan Flask
```bash
python app.py
# Flask berjalan di http://localhost:5000
```

### 7. Setup PHP (XAMPP)
- Copy semua file `.php` ke folder `htdocs/drivingassist/`
- Pastikan Apache berjalan
- Akses via `http://localhost/drivingassist/login.php`

---

## 🚀 Fitur

- ✅ Login & Register dengan role (Admin / User)
- ✅ Real-time object detection via webcam (YOLOv8)
- ✅ Estimasi jarak: **Danger** < 1m | **Attention** 1–2m | **Safe** > 2m
- ✅ Alert log otomatis tersimpan ke database
- ✅ Dashboard admin (statistik user, sesi, alert)
- ✅ Halaman profil & monitoring history per user
- ✅ Rate limiting pada register endpoint

---

## 📁 Struktur File

```
DrivingAssist-PBL/
├── admin/
│   └── dashboard.php       # Dashboard khusus admin
├── app.py                  # Flask backend utama
├── config.php              # Konfigurasi & helper PHP
├── dashboard.php           # Dashboard user
├── login.php
├── logout.php
├── register.php
├── profil.php
├── drivingassist_schema.sql  # Schema database (tanpa data)
├── requirements.txt
├── env.example
└── .gitignore
```

---

## 🔒 Catatan Keamanan

- File `.env` **tidak di-commit** ke Git (ada di `.gitignore`)
- File model `yolov8n.pt` **tidak di-commit** (download manual)
- Password di-hash menggunakan **bcrypt**
- Session dikelola oleh Flask dengan secret key dari `.env`

---

## 👥 Tim

Proyek PBL — Politeknik / Universitas
