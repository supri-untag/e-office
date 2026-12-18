# SIPADU — Fakultas Hukum UNTAG Semarang

SIPADU (Sistem Persuratan dan Disposisi Terpadu) adalah aplikasi persuratan dan disposisi digital Fakultas Hukum Universitas 17 Agustus 1945 Semarang. Dibangun dengan Laravel 13, Vue 3 + TypeScript, Inertia 3, Tailwind CSS 4, dan komponen shadcn-vue dari Laravel Official Vue Starter Kit.

## Menjalankan aplikasi

Prasyarat: PHP 8.5, Composer, Node.js 22.13+ dan MySQL/MariaDB. Sesuaikan `.env` dengan database lokal. Jangan menggunakan perintah reset database untuk instalasi yang sudah berisi data.

```sh
composer install
npm ci
# Untuk instalasi baru: salin .env.example ke .env dan jalankan php artisan key:generate.
php artisan migrate
php artisan db:seed
php artisan eoffice:create-admin
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

`eoffice:create-admin` meminta nama, email dan kata sandi melalui terminal. Opsi `--generate` membuat kata sandi acak. Tidak ada kata sandi administrator bawaan dalam source code. Seeder mengisi unit, jabatan, klasifikasi, tindakan, role dan permission; tidak membuat surat atau pengguna contoh. Role yang sudah dikustomisasi tidak direset oleh seeder.

Untuk pengembangan frontend, jalankan `npm run dev` di terminal terpisah.

## Fitur dan penggunaan

- **Surat:** simpan/edit/hapus draft, kirim langsung ke pengguna atau jabatan aktif, tembusan, balas, teruskan, tanda penting, arsip pribadi, pencarian dan pagination.
- **Dokumen:** lampiran privat, pratinjau PDF/gambar dan unduhan terotorisasi. Batas aplikasi 20 MB per berkas dan total 50 MB per surat.
- **Disposisi:** tindakan dan instruksi per penerima, tenggat, pelimpahan berjenjang dengan pencegahan siklus, laporan hasil, verifikasi, perbaikan, pembatalan beralasan dan cetak PDF.
- **Officer:** registrasi surat eksternal, nomor agenda per unit/tahun, distribusi dokumen asli, buku agenda dan rekap tahunan unit.
- **Administrator:** pengguna, multi-role/permission, unit, jabatan/pemegang jabatan, master tindakan, klasifikasi dan metadata audit. Administrator tidak memperoleh akses otomatis ke semua isi surat.
- **Akun:** login akun aktif, logout, profil dan penggantian sandi. Reset sandi menggunakan broker Fortify; pengiriman email memerlukan konfigurasi mailer.

Buka **Pengguna** untuk menambah akun dan memberi role **Officer**, **Pimpinan**, **User**, atau kombinasi role. Akun Officer harus memiliki unit. Tentukan pemegang jabatan di **Jabatan**. Tujuan jabatan kosong/ambigu ditolak; pilih pengguna langsung sampai penugasannya diperbaiki. Arsip pribadi tidak mengubah kotak surat pengguna lain.

Logo universitas dan banner kumpulan logo berasal dari aset yang disediakan pengguna, di `public/branding`.

## Notifikasi dan proses latar

Notifikasi persisten disimpan bersama transaksi surat. Inbox melakukan rekonsiliasi setiap 15 detik saat halaman aktif. Untuk WebSocket, isi konfigurasi `REVERB_*` dan `VITE_REVERB_*`, atur `BROADCAST_CONNECTION=reverb`, lalu build frontend ulang. `REVERB_ALLOWED_ORIGINS` berisi hostname yang diizinkan, dipisahkan koma. Jangan memasukkan secret Reverb ke variabel `VITE_*`.

Jalankan proses berikut melalui Supervisor/systemd untuk deployment:

```sh
php artisan queue:work --tries=5 --timeout=30
php artisan reverb:start
php artisan schedule:work
```

Event outbox tetap tersimpan bila pengiriman push gagal dan dijadwalkan ulang. Event privat hanya membawa identitas resource; detail tetap diperiksa melalui authorization. Konfigurasi Redis tersedia melalui konfigurasi queue/cache Laravel; instalasi lokal dapat memakai driver database.

## Sebelum produksi

- Konfigurasikan SMTP, HTTPS/WSS, `APP_ENV=production`, `APP_DEBUG=false`, secure session cookie, hostname aplikasi dan origin Reverb.
- Instal ClamAV dan isi `EOFFICE_SCANNER` dengan path absolut executable `clamscan`. Unggahan produksi ditolak jika scanner tidak dikonfigurasi atau pemeriksaan gagal. Berkas lokal tanpa antivirus hanya berstatus `validated`, bukan hasil pemindaian antivirus; berkas tersebut tidak dapat diunduh dalam mode produksi. PDF aktif/terenkripsi ditolak.
- Atur PHP `upload_max_filesize=20M`, `post_max_size=64M`, dan batas unggahan Nginx agar sesuai batas aplikasi.
- Storage surat harus privat dan ikut dibackup bersama database. Tetapkan kebijakan retensi, uji restore, dan jalankan UAT dengan akun dari beberapa unit.
- Pastikan queue, scheduler dan Reverb dipantau. Target performa, beban serentak dan latensi pada PRD masih perlu dibuktikan melalui load test.

Penomoran surat resmi tetap manual. MFA, pengingat tenggat, ekspor register, SSO, OCR, integrasi WhatsApp, persetujuan surat resmi dan tanda tangan elektronik tersertifikasi belum termasuk implementasi ini. Cetak disposisi mencatat identitas akun dan timestamp.

## Verifikasi

```sh
php artisan test --compact
npm run types:check
npm run build
vendor/bin/pint --format agent
composer audit
npm audit
```

Feature test menggunakan SQLite `:memory:`, mailer array dan storage palsu untuk lampiran. Pengujian tidak mereset database MySQL aplikasi atau mengirim email nyata.
