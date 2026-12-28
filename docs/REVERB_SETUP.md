# Panduan Konfigurasi & Deployment Laravel Reverb (Real-Time Collaboration)

Aplikasi Dadhen Mandiri menggunakan **Laravel Reverb**, **Laravel Echo**, dan **Pusher JS** untuk kolaborasi real-time pada modul **Analisa**, **Payroll**, dan **Uang Makan**.

## 1. Variabel Environment (`.env`)

### Lingkungan Lokal (Development)
```env
BROADCAST_CONNECTION=reverb
QUEUE_CONNECTION=sync

REVERB_APP_ID=842910
REVERB_APP_KEY=dadhenreverbkey2026
REVERB_APP_SECRET=dadhenreverbsecret2026local
REVERB_HOST="localhost"
REVERB_PORT=8080
REVERB_SCHEME=http
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
```

Menjalankan server lokal (2 terminal):
1. `php artisan serve`
2. `php artisan reverb:start`

### Lingkungan Produksi (HTTPS / WSS Reverse Proxy)
Ganti credential `REVERB_APP_ID`, `REVERB_APP_KEY`, dan `REVERB_APP_SECRET` dengan nilai unik yang kuat:
```env
BROADCAST_CONNECTION=reverb
QUEUE_CONNECTION=database

REVERB_APP_ID=100001
REVERB_APP_KEY=isi_dengan_app_key_acak_yang_kuat
REVERB_APP_SECRET=isi_dengan_app_secret_acak_yang_kuat
REVERB_HOST="app.domainanda.com"
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
```

Jika menjalankan multi-worker Reverb di belakang load balancer, aktifkan Redis scaling:
```env
REVERB_SCALING_ENABLED=true
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

## 2. Reverse Proxy Nginx (WSS pada Port 443)
Teruskan traffic WebSocket `/app` dan `/apps` dari Nginx ke proses Reverb internal (`127.0.0.1:8080`):
```nginx
location /app {
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header Scheme $scheme;
    proxy_set_header SERVER_PORT $server_port;
    proxy_set_header REMOTE_ADDR $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_pass http://127.0.0.1:8080;
}
```

## 3. Process Manager (Supervisor)
Pastikan daemon Reverb tetap berjalan di background:
```ini
[program:dadhen-reverb]
command=php /var/www/dadhen-mandiri/artisan reverb:start --host=0.0.0.0 --port=8080
directory=/var/www/dadhen-mandiri
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/dadhen-mandiri/storage/logs/reverb.log
stopwaitsecs=3600
```

## 4. Arsitektur Keamanan Channel
- **Analisa (`presence-analisa.sheet.{sheetId}`):** Hanya anggota grup / Owner yang berwenang dan lolos validasi arsip, pembatasan lembar kerja (`Margin`/`Pendukung`/`Rank`), serta password workspace tahun/grup.
- **Payroll (`presence-payroll.period.{periodId}`):** Ketat **Owner-Only** (`$user->isOwner() && $user->isActive()`); Admin atau akun nonaktif ditolak (`403`) di `/broadcasting/auth`.
- **Uang Makan (`presence-meal-allowance.workspace.{workspaceId}`):** Hanya Owner dan Admin anggota grup yang telah membuka kunci workspace bulan tersebut.
