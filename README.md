# 📡 Sistem Monitoring Access Point Berbasis Web

Aplikasi monitoring Access Point berbasis web untuk keperluan akademik (Tugas Akhir) yang dibangun dengan PHP Native, MySQL, dan Bootstrap.

## 🎯 Deskripsi Aplikasi

Aplikasi ini berfungsi untuk:

- ✅ Menampilkan availabilitas Access Point (Online / Offline) - via SNMP
- ✅ Menampilkan trafik bandwidth dalam bentuk grafik time-series (Chart.js) - via SNMP
- ✅ Menampilkan jumlah pengguna yang sedang terhubung - via SNMP
- ✅ Menyediakan manajemen data Access Point (CRUD)
- ✅ Menyediakan sistem login dan manajemen hak akses (role-based)
- ✅ Menyajikan dashboard monitoring interaktif berbasis web
- ✅ Menggunakan protokol SNMP untuk komunikasi detail dengan Access Point
- ⚠️ **MODE MONITORING**: Aplikasi menggunakan SNMP (v1/v2c) untuk semua pemeriksaan. PING/ICMP fallback telah dihapus.

## 🛠️ Teknologi yang Digunakan

### Backend
- **PHP Native** (tanpa framework) - v7.4 atau lebih tinggi
- **MySQL** - Database relasional
- **SNMP Protocol** - snmpget, snmpwalk untuk komunikasi dengan AP

### Frontend
- **Bootstrap 5** - UI/Layout dan komponen
- **Chart.js** - Visualisasi data grafik
- **HTML5, CSS3, JavaScript** - Web standards

### Server
- **XAMPP** / **Apache** - Web server
- **PHP** - Server-side scripting

## 📋 Struktur Folder Aplikasi

```
/monitoring-ap
│
├── /config
│   ├── database.php          # Konfigurasi database MySQL
│   ├── snmp.php              # Fungsi-fungsi SNMP
│   └── session.php           # Konfigurasi session
│
├── /auth
│   ├── login.php             # Halaman login
│   ├── logout.php            # Proses logout
│   └── cek_login.php         # Redirect login check
│
├── /middleware
│   ├── auth_check.php        # Middleware autentikasi
│   └── csrf.php              # Proteksi CSRF
│
├── /admin
│   ├── dashboard.php         # Dashboard admin
│   └── access_point.php      # Detail AP untuk admin
│
├── /superadmin
│   ├── dashboard.php         # Dashboard superadmin
│   ├── access_point.php      # Manajemen AP (CRUD)
│   └── manage_admin.php      # Manajemen user
│
├── /api
│   └── snmp_fetch.php        # API endpoint SNMP
│
├── /helpers
│   ├── access_point.php      # Helper functions AP
│   └── user.php              # Helper functions User
│
├── /assets
│   ├── /css
│   │   └── style.css         # Custom styling
│   ├── /js
│   │   └── main.js           # Custom JavaScript
│   └── /img
│
├── /templates
│   ├── header.php            # Template header
│   └── footer.php            # Template footer
│
├── index.php                 # Entry point aplikasi
├── schema.sql                # SQL database schema
└── README.md                 # File dokumentasi ini
```

## 📊 Struktur Database

### Tabel: users
Manajemen akses dan autentikasi pengguna.

| Field | Type | Keterangan |
|-------|------|-----------|
| id_user | INT (PK, AI) | ID unik pengguna |
| username | VARCHAR(50) | Username login (UNIQUE) |
| password | VARCHAR(255) | Password (bcrypt hash) |
| nama | VARCHAR(100) | Nama lengkap pengguna |
| role | ENUM | Role: superadmin, admin |
| created_at | TIMESTAMP | Waktu pembuatan akun |
| updated_at | TIMESTAMP | Waktu update terakhir |

### Tabel: access_point
Data master dan konfigurasi monitoring SNMP.

| Field | Type | Keterangan |
|-------|------|-----------|
| id_ap | INT (PK, AI) | ID unik Access Point |
| nama_ap | VARCHAR(100) | Nama perangkat |
| merk | VARCHAR(50) | Merek AP |
| lokasi | VARCHAR(150) | Lokasi pemasangan |
| ip_address | VARCHAR(45) | IP Address AP (UNIQUE) |
| community | VARCHAR(100) | SNMP community string |
| oid_status | VARCHAR(100) | OID status perangkat |
| oid_traffic | VARCHAR(100) | OID bandwidth traffic |
| oid_user | VARCHAR(100) | OID jumlah user |
| status | ENUM | Status: Online/Offline |
| created_at | TIMESTAMP | Waktu pembuatan |
| updated_at | TIMESTAMP | Waktu update terakhir |

### Tabel: monitoring
Data log monitoring hasil SNMP.

| Field | Type | Keterangan |
|-------|------|-----------|
| id_monitor | BIGINT (PK, AI) | ID unik monitoring |
| id_ap | INT (FK) | Foreign key ke access_point |
| trafik_bandwidth | BIGINT | Nilai throughput (bytes) |
| jumlah_user | INT | Jumlah pengguna terhubung |
| status_ap | ENUM | Status: Online/Offline |
| waktu_monitoring | DATETIME | Waktu pengambilan data |

## 🔐 Sistem Login dan Autentikasi

### Akun Default (Testing)

| Role | Username | Password |
|------|----------|----------|
| Super Admin | superadmin | superadmin123 |
| Admin | admin | admin123 |

**⚠️ Catatan:** Password default akan di-hash menggunakan bcrypt di database. Jangan gunakan untuk production.

### Fitur Keamanan
- ✅ Password hashing menggunakan bcrypt
- ✅ Session-based authentication
- ✅ CSRF token protection
- ✅ SQL injection prevention (prepared statements)
- ✅ Input validation dan sanitization
- ✅ Security headers (X-Frame-Options, X-Content-Type-Options, dll)

## 👥 Hak Akses Pengguna (RBAC)

### Super Admin
- ✅ Login ke sistem
- ✅ Mengelola data Access Point (CRUD)
- ✅ Mengelola data Admin (CRUD)
- ✅ Melihat seluruh data monitoring
- ✅ Mengakses seluruh menu sistem
- ✅ Melihat dashboard comprehensive

### Admin
- ✅ Login ke sistem
- ✅ Melihat dashboard monitoring
- ✅ Melihat data Access Point
- ✅ Melihat data monitoring dan statistik
- ❌ Tidak dapat mengelola data admin
- ❌ Tidak dapat menghapus akun
- ❌ Tidak dapat menambah AP

## 📡 Mekanisme Monitoring SNMP
### Dukungan SNMP
- ✅ **SNMPv1** — Didukung (community-based)
- ✅ **SNMPv2c** — Didukung dan direkomendasikan (community-based)
- ⚠️ **SNMPv3** — Disebut di dokumentasi, tetapi **tidak diimplementasikan** dalam kode saat ini. `config/snmp.php` tidak menangani otentikasi/enkripsi SNMPv3.

### Mode Monitoring (SNMP saja)
Aplikasi sekarang menggunakan SNMP (v1/v2c) untuk semua pemeriksaan dan pengambilan data. Fungsi PING/ICMP telah dihapus dari implementasi sehingga perangkat harus dikonfigurasi dengan SNMP untuk dapat dipantau.

Fitur utama:
- AP dengan SNMP → Status + Bandwidth + User Count (via SNMP)

### Cara Kerja (ringkas)
1. Aplikasi membaca konfigurasi dari tabel `access_point` (IP, community, OID).
2. SNMP Query (jika OID & community tersedia):
        - Timeout: 0.5 detik (konstanta `SNMP_TIMEOUT` = 500000 mikrodetik di `config/snmp.php`)
        - Retry: 1x (konstanta `SNMP_RETRIES` = 1)
        - Hasil status dicache selama 300 detik (5 menit) oleh `checkAccessPointStatus()`.
3. Hasil monitoring disimpan ke tabel `monitoring` dan disajikan oleh API untuk Chart.js.

### Catatan
Fitur PING/ICMP telah dihapus; gunakan SNMP v1/v2c pada perangkat (AP atau MikroTik) untuk pemantauan.

### SNMP Compatibility Details:
- **[SNMP_FINAL_ANSWER.md](SNMP_FINAL_ANSWER.md)** - Jawaban lengkap tentang SNMP
- **[SNMP_COMPATIBILITY.md](SNMP_COMPATIBILITY.md)** - Penjelasan teknis SNMP
- **[SNMP_TESTING_CHECKLIST.md](SNMP_TESTING_CHECKLIST.md)** - Testing procedure

### Cara Kerja
1. Aplikasi mengambil data dari database tabel `access_point`
2. Berdasarkan IP address, community string, dan OID yang tersimpan
3. **SNMP Mode**: Menggunakan `snmpget()` untuk mengambil nilai tunggal
4. Data hasil monitoring disimpan ke tabel `monitoring`

### OID Default (Umum)
```
Status:         1.3.6.1.2.1.1.3.0
Traffic:        1.3.6.1.2.1.2.2.1.10.1
User Count:     1.3.6.1.2.1.25.3.2.1.5.1
```

**Catatan:** OID dapat berbeda tergantung merek dan model. Sesuaikan dengan dokumentasi AP.

## 🚀 Instalasi dan Setup

### Prerequisites
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau MariaDB
- Apache dengan mod_rewrite (opsional)
- XAMPP / Local server environment

### Langkah Instalasi

#### 1. Download/Copy Aplikasi
```bash
# Copy folder ke htdocs
cp -r monitoring-ap C:/xampp/htdocs/
```

#### 2. Setup Database
```bash
# Login ke phpMyAdmin atau MySQL CLI
mysql -u root

# Execute schema
mysql -u root < schema.sql

# Atau import manual dari phpMyAdmin
```

#### 3. Konfigurasi Database (opsional)
Edit `config/database.php` jika database config berbeda:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'wifi_monitoring');
```

#### 4. Set Folder Permissions
```bash
# Windows tidak memerlukan, tapi untuk Linux:
chmod 755 /path/to/monitoring-ap
chmod 644 /path/to/monitoring-ap/*.php
```

#### 5. Enable SNMP Extension (opsional)
Edit `php.ini`:
```
extension=php_snmp.dll  ; Windows
extension=snmp.so       ; Linux
```

#### 6. Akses Aplikasi
```
http://localhost/monitoring-ap
http://localhost/monitoring-ap/auth/login.php
```

## 📖 Panduan Penggunaan

### Login ke Sistem
1. Buka aplikasi di browser
2. Masukkan username dan password
3. Klik tombol "Masuk"
4. Akan redirect ke dashboard sesuai role

### Superadmin - Menambah Access Point
1. Menu: Kelola AP
2. Klik tombol "Tambah AP"
3. Isi form dengan data AP
4. Pastikan IP Address unik
5. Sesuaikan OID dengan perangkat
6. Klik "Tambah"

### Superadmin - Mengelola User
1. Menu: Kelola Admin
2. Klik "Tambah User" untuk user baru
3. Isi username, nama, password, dan role
4. Klik "Tambah"
5. Untuk edit/delete, gunakan tombol action

### Admin - Monitoring AP
1. Login sebagai admin
2. Dashboard menampilkan summary status semua AP
3. Klik detail AP untuk melihat grafik trafik dan statistik
4. Auto-refresh setiap 60 detik

### SuperAdmin - Monitoring Comprehensive
1. Login sebagai superadmin
2. Dashboard menampilkan summary lengkap
3. Dapat mengelola AP dan user
4. Dapat melihat semua data monitoring

## 📈 Fitur Dashboard

### Summary Cards
- Status AP online/offline
- Total Access Point
- Uptime percentage

### Grafik
- Bandwidth time-series (24 jam)
- Real-time updates
- Responsive chart

### Tabel Data
- Daftar AP dengan status terkini
- Bandwidth terakhir
- Jumlah pengguna
- Waktu update terakhir

## 🐛 Troubleshooting

### Error: "Connection failed"
- Check MySQL server running
- Verify database credentials di `config/database.php`
- Ensure database `wifi_monitoring` exists

### Error: "Class 'mysqli' not found"
- Uncomment extension `php_mysqli` di php.ini
- Restart Apache

### SNMP tidak berfungsi
- Install SNMP extension: `php_snmp.dll` (Windows)
- Verify AP IP address reachable
- Check SNMP community string correct
- Check OID sesuai dengan perangkat

### Session tidak berfungsi
- Ensure session.save_path writable
- Check cookies enabled di browser
- Verify `session.start()` dipanggil

## 📝 Catatan Penting

### Untuk Production
- Ubah default password superadmin dan admin
- Gunakan HTTPS untuk komunikasi
- Set proper file permissions
- Disable error display
- Setup log rotation
- Regular database backup
- Implement rate limiting untuk login

### Fallback SNMP
Jika extension SNMP tidak tersedia, aplikasi akan generate dummy data untuk testing akademik. Data real SNMP dapat diaktifkan setelah extension terinstall.

## 📚 Dokumentasi Teknis

### Flow Autentikasi
```
Login Page → Verify Credentials → Create Session → Redirect to Dashboard
```

### Flow Monitoring
```
API Call → Check SNMP → Get Data/Dummy → Save to DB → Return JSON → Display Chart
```

### Database Relations
```
Users (1) ──→ (Many) Monitoring ← (1) Access Point
        (1) ──→ (Many) Access Point
```

## 🔄 Version Information

- **Version:** 1.0.0
- **Release Date:** 2026
- **Status:** Stable
- **License:** Educational (Tugas Akhir)

## 👨‍💼 Support & Contact

Untuk bantuan teknis atau pertanyaan, silakan:
- Check database schema
- Review error logs
- Verify configuration files
- Test SNMP connectivity

## 📜 License

Aplikasi ini dikembangkan untuk keperluan akademik (Tugas Akhir). Penggunaan komersial memerlukan modifikasi dan approval khusus.

---

**Selamat menggunakan Sistem Monitoring Access Point! 📡✨**
