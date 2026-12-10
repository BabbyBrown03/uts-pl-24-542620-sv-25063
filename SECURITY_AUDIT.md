# Audit Keamanan — Admin Inventaris Barang

**Branch:** `fitur/hardening-keamanan` · **Tanggal:** 10 Desember 2026
**Ruang lingkup:** rahasia & riwayat git, Dockerfile, build context, Docker Compose, dependency, dan scanning otomatis.

## 1. Metode

Audit dilakukan dari dua sisi: (a) mencari nilai rahasia di working tree **dan** seluruh riwayat git, lalu (b) memeriksa permukaan yang terbuka (port, user container, isi image). Setiap temuan diperbaiki lebih dulu, baru diverifikasi ulang dengan perintah yang bisa direproduksi (lihat §4). Scanning memakai Trivy 0.77.0 dengan filter yang sama seperti workflow: `--severity CRITICAL,HIGH --ignore-unfixed`.

## 2. Temuan dan perbaikan

| # | Temuan | Risiko | Perbaikan |
|---|---|---|---|
| 1 | Password admin Grafana tertulis di `docker-compose.yml` (`GF_SECURITY_ADMIN_PASSWORD=GantiSaya123!`) | Tinggi | Nilai **diganti lebih dulu**, lalu dihapus dari repo. Compose memakai `${GRAFANA_ADMIN_PASSWORD:?...}` sehingga gagal start bila kosong. Password baru hanya ada di `.env` (tidak di-commit) dan volume Grafana di-reset ke nilai baru. |
| 2 | Seeder membuat akun `admin@inventaris.test` / `password123` | Tinggi | Nilai **diganti**. Seeder membaca `ADMIN_PASSWORD`; di `APP_ENV=production` ia **menolak jalan** bila kosong. Di lokal/testing hanya membuat password acak sekali pakai. Password lama kini ditolak (HTTP 422). |
| 3 | Default DB lemah (`secret`, `rootsecret`) di compose | Sedang | Semua password wajib lewat `${VAR:?}`; tidak ada fallback yang bisa ditebak. |
| 4 | Compose mempublikasikan 7 port: MySQL `3307`, API `8000`, frontend `8080→80`, Prometheus `9090`, Grafana `3000`, cAdvisor `8081`, node-exporter `9100` | Tinggi | Menjadi **3 port** yang semuanya diikat ke `127.0.0.1` (tidak terbuka ke LAN): frontend `8080`, Grafana `3000`, Prometheus `9090`. MySQL, backend, cAdvisor, node-exporter hanya di jaringan internal Compose. |
| 5 | Dockerfile memakai tag bergerak (`1-php8.3`, `php:8.3`, `nginx:1.27`) dan berjalan sebagai **root** | Tinggi | Tag dikunci persis: `dunglas/frankenphp:1.14.1-php8.3-alpine`, `php:8.3.27-fpm-alpine3.22`, `nginxinc/nginx-unprivileged:1.31.7-alpine3.24`, `node:22.12.0-alpine3.21`, `composer:2.8.8`, `mysql:8.4.13`. Runtime `USER www-data` / `USER nginx` (UID 101). Kepemilikan file diperbaiki dengan `COPY --chown`, **bukan** dengan menghapus `USER`. Terbukti: `whoami` → `www-data` dan `nginx`. |
| 6 | `.dockerignore` belum menutup file pengujian | Sedang | Backend: `.env*`, `vendor`, `node_modules`, `tests`, `phpunit.xml`, `**/*Test.php`. Frontend: `.env*`, `node_modules`, `dist`, `**/*.test.*`, `**/*.spec.*`, `scripts`. |
| 7 | Tidak ada scanning otomatis | Tinggi | `.github/workflows/trivy.yml`: berjalan pada **setiap push** dan **mingguan** (`cron '0 2 * * 1'`), `severity: CRITICAL,HIGH`, `ignore-unfixed: true`, scan filesystem + image backend/frontend. |
| 8 | Dependency rentan: `laravel/framework` v12.70.0, `symfony/yaml` v7.4.21, `follow-redirects` 1.16.1; base image Alpine membawa 27 CVE yang sudah ada patch | Tinggi | `laravel/framework` → v12.76.0, `symfony/yaml` → v7.4.25, `follow-redirects` → 1.16.3, dan `apk upgrade` pada stage final frontend. `composer audit` bersih; image frontend dari 27 → **0**. |
| 9 | Kredensial demo ditampilkan di UI login dan README | Rendah | Petunjuk hanya muncul saat `npm run dev`; README memakai `ADMIN_EMAIL`/`ADMIN_PASSWORD` dari `.env`, bukan nilai literal. |
| 10 | Regresi yang ditemukan saat verifikasi: probe blackbox masih menuju `frontend:80` setelah Nginx pindah ke 8080 (`probe_success=0`) | Sedang | Target diperbaiki ke `frontend:8080`; `probe_success` kembali `1`. |

### Rahasia di riwayat git

`.env` **tidak pernah** masuk riwayat: `git log --all -- .env backend/.env frontend/.env` tidak mengembalikan commit apa pun, dan tidak ada `APP_KEY`/private key yang ter-commit. Yang ada di riwayat hanyalah **kredensial demo** (`password123`, `GantiSaya123!`). Sesuai urutan yang diminta, nilainya **diganti lebih dulu**; setelah rotasi keduanya sudah tidak berlaku (login lama → 422/401), sehingga nilai lama di riwayat menjadi inert.

## 3. Sengaja tidak diperbaiki (dan alasannya)

- **Riwayat git tidak ditulis ulang.** Nilai yang bocor hanyalah kredensial demo lokal yang sudah dirotasi dan tidak lagi berlaku. Menulis ulang riwayat akan mengubah hash semua commit, memutus PR/branch bersama, dan tetap tidak menghapus salinan di clone/fork. Rotasi memberi hasil keamanan yang sama tanpa merusak kolaborasi.
- **Dockerfile Laravel Sail di dalam `backend/vendor/`.** Itu kode pihak ketiga untuk development, tidak pernah dibangun oleh proyek ini; mengedit `vendor` akan hilang saat `composer install`. Temuan Trivy untuk file itu hanya relevan bila Sail dipakai.
- **Advisory `vite`/`esbuild` (devDependency).** Keduanya hanya alat build dan **tidak ada di image runtime** (scan image melaporkan 0 file bahasa). Perbaikannya menuntut lompatan breaking ke Vite 8; dicatat, tidak dipaksa.
- **Mount `cadvisor` (`/var/run`, `/sys`, `/var/lib/docker`).** Memang diperlukan untuk metrik container; risikonya ditekan karena cAdvisor **tidak** dipublikasikan ke host.
- **Pin per-tag, bukan per-digest.** Tag persis sudah menghilangkan `latest`/tag bergerak. Digest akan lebih reproducible, tetapi menyulitkan patch keamanan rutin; ini kompromi yang disadari.
- **Port monitoring dipertahankan.** Grafana & Prometheus adalah bukti tugas monitoring; keduanya hanya `127.0.0.1` dan Grafana tetap butuh login.
- **Literal `password123` di file test.** Hanya fixture untuk database test yang terisolasi; bukan kredensial produksi dan tidak pernah dipakai seeder produksi.

## 4. Bukti pemeriksaan

| Pemeriksaan | Perintah | Hasil |
|---|---|---|
| Rahasia di riwayat | `git log --all --oneline -- .env backend/.env frontend/.env` | kosong (tidak pernah di-commit) |
| Nilai `.env` bocor ke file tracked | bandingkan nilai `.env` dengan `git ls-files` | tidak ada kecocokan |
| Secret scan | `trivy fs --scanners secret --severity CRITICAL,HIGH <export bersih>` | exit 0, tidak ada secret |
| User container | `docker compose exec backend whoami` · `... frontend whoami` | `www-data` · `nginx` |
| Port terpublikasi | `docker compose ps` | hanya `127.0.0.1:8080`, `:3000`, `:9090` |
| Kesehatan aplikasi | `GET /health`, `GET /api/health`, login admin baru | 200, 200, 200 |
| Rotasi terbukti | login `password123` / Grafana `GantiSaya123!` | ditolak 422 / 401 |
| Trivy filesystem | export bersih tanpa `.git`/`.env`/deps | **0 vulnerability, 0 secret, 0 misconfig** |
| Trivy image backend | `trivy image ...backend:latest` | **0** (CRITICAL/HIGH, fixed) |
| Trivy image frontend | sebelum/sesudah `apk upgrade` | **27 → 0** |
| Dependency | `composer audit` · `npm ls follow-redirects` | bersih · 1.16.3 |
| Regresi | `php artisan test` · `npm run build` · `probe_success{job="frontend"}` | 18 passed (62 assertions) · sukses · 1 |

## 5. Lampiran

- `.gitignore` — `.env`, `/backend/.env`, `/frontend/.env`, `vendor`, `node_modules`, `dist`, log/cache, file test.
- `.env.example` (root, backend, frontend) — hanya placeholder; `ADMIN_PASSWORD` dan `GRAFANA_ADMIN_PASSWORD` wajib diisi, tanpa nilai asli.
- Workflow: `.github/workflows/trivy.yml`; Dockerfile: `backend/Dockerfile.frankenphp`, `backend/Dockerfile`, `frontend/Dockerfile`; build context: `backend/.dockerignore`, `frontend/.dockerignore`.
