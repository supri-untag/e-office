# Product Requirements Document
## E-Office FH UNTAG Semarang

**Sistem Informasi Persuratan dan Disposisi Digital**
Versi 1.0 • 16 Desember 2026 • Status: Rancangan untuk validasi
Pemilik produk: Fakultas Hukum Universitas 17 Agustus 1945 Semarang

## 01. Visi produk dan ruang lingkup

### Latar belakang dan tujuan
Aplikasi web persuratan internal yang memungkinkan pengguna mengirim surat langsung kepada pengguna lain, tanpa persetujuan Officer sebagai syarat pengiriman. Officer memiliki fungsi tambahan untuk mencatat surat dari luar sistem, memberi nomor agenda, dan mendistribusikannya. Pimpinan atau pengguna berwenang memberikan disposisi digital mengikuti lembar disposisi fakultas. Dokumen asli, riwayat distribusi, tindakan, dan hasil tindak lanjut dapat ditelusuri dalam satu sistem.

- Mengurangi distribusi fisik serta pencatatan berulang; satu surat disimpan sebagai satu sumber dokumen.
- Memastikan surat masuk tersedia bagi penerima segera setelah transaksi pengiriman berhasil.
- Memantau pembacaan surat dan penyelesaian disposisi secara individual, termasuk disposisi berjenjang.
- Menjaga kerahasiaan dokumen dan kesinambungan arsip ketika pengguna atau jabatan berubah.

### Ruang lingkup dan prioritas
| Prioritas | Cakupan |
|---|---|
| P0 — MVP | Login, master user/role/unit/jabatan, draft, pengiriman langsung, surat masuk/terkirim, registrasi dan distribusi Officer, PDF preview, disposisi lengkap, laporan tindak lanjut, notifikasi, pencarian, arsip, audit trail, cetak lembar disposisi. |
| P1 — Penguatan | Penomoran surat otomatis yang fleksibel, kelompok penerima, ekspor laporan, pengingat tenggat, MFA, dashboard kinerja, pengaturan retensi dan delegasi jabatan. |
| P2 — Pengembangan | Alur persetujuan surat resmi, tanda tangan elektronik tersertifikasi, integrasi SSO/sistem akademik, OCR, integrasi email eksternal dan WhatsApp. |

### Ukuran keberhasilan (target awal, bukan hasil pengujian)
| Metrik | Target usulan |
|---|---|
| Pengiriman | 100% transaksi kirim yang berhasil memiliki record penerima; tidak ada duplikasi akibat retry. |
| Kecepatan | Inbox tersedia setelah commit; notifikasi real-time p95 ≤ 3 detik pada kondisi uji normal. |
| Akuntabilitas | 100% aksi kirim, distribusi, disposisi, dan perubahan status memiliki jejak audit. |
| Adopsi | ≥ 90% surat internal unit pilot tercatat di sistem setelah masa transisi yang disepakati. |

## 02. Aktor, organisasi dan otorisasi

Role sistem berbeda dari jabatan struktural. Satu akun dapat mempunyai beberapa role dan penugasan jabatan; hak akses dievaluasi berdasarkan permission, unit, hubungan terhadap surat, dan klasifikasi kerahasiaan. Officer tetap mempunyai fungsi User. Administrator dapat melakukan fungsi User atas suratnya sendiri jika diberikan permission terkait, bukan membaca semua surat.

| Kapabilitas | Administrator | Officer | User |
|---|---|---|---|
| Master user, role, unit, jabatan, tindakan | Ya | Tidak | Tidak |
| Buat, kirim, terima, balas, teruskan surat | Jika diberi akses | Ya | Ya |
| Registrasi surat eksternal dan distribusi | Jika juga Officer | Sesuai unit | Tidak |
| Buku agenda dan laporan unit | Jika diberi akses khusus | Sesuai unit | Tidak |
| Membuat disposisi | Berdasarkan permission dan jabatan | Berdasarkan permission dan jabatan | Berdasarkan permission dan jabatan |
| Melaporkan hasil disposisi | Jika ditugaskan | Jika ditugaskan | Jika ditugaskan |
| Arsip pribadi | Jika diberi akses | Ya | Ya |
| Audit teknis | Ya, metadata terbatas | Sesuai unit dan izin | Riwayat surat terkait |

### Jabatan tujuan disposisi awal
Dekan; Wakil Dekan I, II, III, IV; Ketua Program Studi S1, S2, M.Kn., S3; serta jabatan/pengguna lain. Daftar tujuan harus berasal dari master jabatan dan penugasan aktif, bukan hardcode. Tujuan jabatan di-resolve ke pemegang jabatan aktif ketika pengiriman; bila kosong atau ambigu, pengirim diminta menentukan penerima. Riwayat menyimpan snapshot nama, jabatan dan unit pada waktu aksi.

### Permission minimum
`letters.create`, `letters.send`, `letters.forward`, `letters.reply`, `letters.view_own`, `letters.archive_own`, `officer.register`, `officer.distribute`, `officer.view_register`, `dispositions.create`, `dispositions.delegate`, `dispositions.respond`, `dispositions.review`, `reports.view_unit`, `masters.manage`, `audit.view`. Seluruh endpoint, unduhan, pencarian, dan channel WebSocket wajib menggunakan policy yang sama; menyembunyikan menu saja tidak cukup.

## 03. Alur persuratan dan aturan bisnis

### A. Surat langsung
User A → Buat surat/draft → Pilih penerima dan tembusan → Lampirkan dokumen → Kirim → Transaksi database → Inbox User B + notifikasi → Baca / balas / teruskan / disposisi jika berwenang.

### B. Surat melalui Officer
Surat fisik atau eksternal → Officer registrasi (asal surat, nomor, tanggal, waktu terima, perihal, dokumen, agenda) → Pilih tujuan → Distribusikan → Inbox penerima, termasuk Dekan bila dituju. Officer dapat mendistribusikan surat yang sudah terdaftar kepada tujuan tambahan tanpa membuat salinan dokumen baru. Registrasi bukan disposisi dan tidak otomatis membuat tugas.

### C. Balasan, penerusan dan pengarsipan
Balasan merupakan surat baru yang merujuk pada surat/thread asal. Penerusan menambah akses penerima atas dokumen asli melalui catatan distribusi yang menyimpan identitas penerus dan pengantar. Penerusan tidak memberikan akses otomatis ke percakapan atau catatan disposisi lain. Arsip pribadi hanya mengubah tampilan mailbox milik pengguna; tidak menghapus surat sumber atau mengubah mailbox penerima lain.

### Aturan bisnis pengiriman
- Draft hanya dapat diakses pembuat atau pihak yang secara eksplisit diberikan hak; tidak tampil di Inbox penerima.
- Penerima wajib minimal satu akun aktif, dapat dipilih sebagai user atau jabatan. Tembusan bersifat informasi, bukan tugas. Duplikasi penerima dicegah.
- Perihal wajib; isi pengantar dan/atau dokumen utama wajib. Surat resmi menggunakan nomor dan tanggal surat; draft boleh belum bernomor. Surat internal nonformal dapat tidak bernomor bila kebijakan mengizinkan.
- Pengiriman menyimpan surat, distribusi, daftar penerima, audit dan event outbox dalam satu transaksi database. Gunakan idempotency key dan constraint unik untuk mencegah pengiriman ganda.
- Surat terkirim tidak dapat diedit sepihak. Koreksi menggunakan surat baru yang merujuk surat sebelumnya; penarikan setelah terkirim bukan fitur MVP.
- Waktu sistem disimpan dalam UTC, ditampilkan Asia/Jakarta (WIB). Nomor agenda unik berdasarkan unit, jenis register dan tahun; dibuat atomik. Nomor surat eksternal dicatat sesuai dokumen asli.
- Status surat: `draft`, `sent`; status penerimaan per delivery: `delivered`, `read` (dibuka oleh pengguna, bukan jaminan dipahami). `archived_at`, `starred_at`, dan `unread` tampilan dikelola terpisah. Read receipt menyimpan waktu baca pertama.

## 04. Modul disposisi digital

### Form berdasarkan lembar fisik Fakultas Hukum
| Kelompok | Field dan perilaku |
|---|---|
| Surat masuk (otomatis) | Nomor agenda, Nomor Surat, Pukul Terima, Tanggal Terima, Tanggal Surat, Asal Surat, Perihal; dokumen asli dapat dipratinjau. Untuk surat langsung tanpa registrasi, agenda dapat kosong dan waktu terima berasal dari delivery. |
| Kepada | Wakil Dekan I–IV; Ketua Program Studi S1, S2, M.Kn., S3; Lainnya (pilih pengguna/jabatan aktif). Multi-select. |
| Untuk | Pilih satu atau beberapa tindakan dari master. Setiap penerima dapat memiliki tindakan berbeda. |
| Catatan / Instruksi | Catatan umum dan instruksi khusus per penerima; wajib untuk tindakan Lainnya. |
| Otorisasi | Nama dan jabatan pemberi disposisi, tanggal dan waktu sistem; bukan klaim tanda tangan elektronik tersertifikasi. |
| Tambahan digital | Tenggat opsional, lampiran tindak lanjut, status penerima, riwayat dan laporan penyelesaian. |

### Master tindakan (sesuai lembar fisik)
| Kode | Nama tindakan | Hasil yang diharapkan (usulan) |
|---|---|---|
| DSP-01 | Ditindaklanjuti | Catatan hasil tindak lanjut. |
| DSP-02 | Diproses | Hasil proses. |
| DSP-03 | Dikoordinasikan | Hasil koordinasi. |
| DSP-04 | Dipelajari | Hasil telaah. |
| DSP-05 | Disiapkan Bahan/Jawaban | Bahan atau dokumen jawaban. |
| DSP-06 | Dilaporkan Kembali | Laporan kepada pemberi disposisi. |
| DSP-07 | Diarsipkan | Konfirmasi arsip. |
| DSP-08 | Segera Dilaksanakan | Hasil pelaksanaan; indikator prioritas. |
| DSP-09 | Lainnya | Tindakan bebas disertai instruksi. |

Master dapat ditambah, diurutkan, dinonaktifkan, tetapi tidak dihapus jika sudah digunakan. Nama tindakan disimpan sebagai snapshot pada penugasan historis.

### Workflow dan status per penerima
Pemberi disposisi → pilih penerima/tindakan/instruksi → kirim → penerima membaca → proses → kirim laporan → pemberi memverifikasi → selesai atau dikembalikan. Penerima berwenang dapat memberikan disposisi lanjutan; setiap cabang ditelusuri ke surat dan penugasan induknya. Pelimpahan tidak otomatis menyelesaikan tugas induk.

| Status | Transisi / pemilik aksi |
|---|---|
| `pending` → `read` | Sistem saat disposisi pertama kali dibuka. |
| `read` → `in_progress` | Penerima memulai pelaksanaan. |
| `in_progress` → `submitted` | Penerima menyerahkan hasil (catatan wajib, lampiran sesuai kebutuhan). |
| `submitted` → `completed` / `revision` | Pemberi disposisi menyetujui atau mengembalikan dengan catatan. |
| `revision` → `in_progress` → `submitted` | Penerima memperbaiki dan mengirim ulang. |
| `cancelled` | Pemberi berwenang membatalkan sebelum selesai dengan alasan; riwayat tetap tersimpan. |

Status `overdue` merupakan indikator turunan bila tenggat lewat dan tugas belum selesai/batal. `forwarded` merupakan peristiwa delegasi, bukan status yang menutupi progres induk. Pengarsipan merupakan atribut mailbox. Disposisi induk selesai secara agregat jika seluruh penugasan aktif telah selesai; pembatalan seluruh penugasan ditampilkan sebagai batal. Batas kedalaman dan lingkup delegasi dapat dikonfigurasi; cegah siklus penugasan pada rantai yang sama.

## 05. Kebutuhan fungsional dan kriteria penerimaan

Seluruh kebutuhan berikut berprioritas P0 kecuali dinyatakan lain. Setiap skenario diuji dengan akun dan unit berbeda.

| ID | Kebutuhan | Kriteria penerimaan |
|---|---|---|
| FR-01 | Autentikasi dan akun | Akun aktif dapat login/logout; akun nonaktif ditolak dan sesi dicabut; reset sandi aman. |
| FR-02 | Master dan permission | Admin dapat mengatur user, unit, role, jabatan, tindakan; user tanpa izin menerima 403. |
| FR-03 | Compose dan draft | Draft dapat disimpan, dibuka kembali, diedit dan dihapus oleh pemilik; penerima tidak melihatnya. |
| FR-04 | Kirim langsung | A mengirim ke B dan C tanpa Officer; keduanya menerima satu delivery, A melihat surat terkirim; retry tidak membuat duplikat. |
| FR-05 | Inbox dan sent | Daftar dipaginasi; filter semua/belum dibaca; membuka surat mencatat read_at individual; penerima lain tetap independen. |
| FR-06 | Lampiran & PDF | Pengguna berizin dapat unggah, preview PDF dan unduh; akses URL oleh akun lain ditolak; file berbahaya/ukuran tidak valid ditolak. |
| FR-07 | Registrasi Officer | Officer mengisi metadata dan dokumen; agenda unik; Officer unit lain tidak dapat melihat registrasi tanpa izin. |
| FR-08 | Distribusi Officer | Distribusi menambah delivery dan audit ke surat asli; kegagalan transaksi tidak mengirim notifikasi. |
| FR-09 | Balas dan teruskan | Balasan membuat surat terkait; penerusan mempertahankan asal dan rantai; penerima baru tidak melihat catatan privat sebelumnya. |
| FR-10 | Disposisi | Pemberi berwenang memilih ≥1 penerima dan ≥1 tindakan per penerima, termasuk Lainnya; seluruh penerima menerima instruksi yang tepat. |
| FR-11 | Delegasi | Penerima berwenang membuat cabang lanjutan; cabang terkait induk; penugasan induk tidak otomatis selesai. |
| FR-12 | Tindak lanjut | Penerima mengirim hasil; pemberi dapat menyetujui atau mengembalikan; revisi dan lampiran tersimpan tanpa menimpa histori. |
| FR-13 | Real-time | Setelah commit, penerima online melihat notifikasi dan badge; penerima offline melihat notifikasi persisten saat login. |
| FR-14 | Search dan filter | Pencarian nomor, perihal, pengirim, agenda, tanggal, status; hasil tidak membocorkan surat di luar izin. |
| FR-15 | Arsip dan penting | User dapat arsip/unarsip dan tandai penting; dokumen asli dan mailbox pengguna lain tidak berubah. |
| FR-16 | Tracking dan audit | Pengguna berhak melihat timeline terkait; audit aksi penting tercatat; log tidak dapat diedit lewat aplikasi. |
| FR-17 | Cetak disposisi | PDF memuat identitas surat, tujuan, tindakan, catatan, identitas pemberi dan tanggal; cabang dapat dicetak terpisah; tidak mengklaim TTE. |
| FR-18 | Buku agenda | Officer melihat register sesuai unit dan periode, serta detail distribusi; laporan tidak membuka isi surat tanpa izin. |
| FR-19 (P1) | Pengingat dan ekspor | Tenggat memicu pengingat idempoten; ekspor register mengikuti filter dan cakupan izin. |

## 06. UI/UX — template wajib Shadcn Vue

**Referensi utama: Shadcn Vue — Mail Application.** Gunakan struktur contoh Mail, bukan dashboard kartu statistik generik. Template merupakan referensi UI, bukan aplikasi persuratan siap pakai. Mulai dari Laravel Official Vue Starter Kit, adaptasi komponen Mail ke versi shadcn-vue yang kompatibel; jangan menyalin dependensi legacy secara membabi buta.

### Layout desktop
| Panel kiri (± 18%) | Panel tengah (± 32%) | Panel kanan (± 50%) |
|---|---|---|
| Identitas E-Office, Buat Surat, folder mailbox, disposisi, menu Officer/Admin sesuai role, profil. | Pencarian, tab Semua/Belum Dibaca, filter, daftar surat berisi pengirim, perihal, nomor, waktu, indikator unread/urgensi. | Header surat, metadata, pengantar, attachment/PDF viewer, tombol balas, teruskan, disposisi, arsip; tab detail, riwayat dan hasil. |

Panel dapat di-resize menggunakan ResizablePanelGroup/Panel/Handle (sesuaikan nama ekspor versi komponen). Sidebar collapsible. Preferensi lebar panel dapat disimpan lokal tanpa data surat. Pada tablet gunakan dua panel; mobile menggunakan navigasi drawer → daftar → detail dengan tombol kembali. Form compose dan disposisi memakai Sheet/Dialog atau halaman penuh di mobile.

### Navigasi dan screen inventory
| Area | Halaman |
|---|---|
| Umum | Login, Dashboard ringkas, Buat Surat, Surat Masuk, Terkirim, Draft, Penting, Arsip, Notifikasi, Profil. |
| Disposisi | Masuk, Keluar, Dalam Proses, Selesai; detail, laporan hasil, riwayat, cetak. |
| Officer | Registrasi, Distribusi, Buku Agenda Masuk/Keluar, Tracking, Arsip Unit, Laporan. |
| Admin | User, Role/Permission, Unit, Jabatan, Master Tindakan, Klasifikasi, Pengaturan, Audit. |

### Design system dan komponen
- Nuansa institusional minimalis, compact, anti-slop; warna utama maroon #771C28, teks #24272E, sekunder #64748B, latar #F8F9FB, surface #FFFFFF. Gunakan semantic CSS variables dan light/dark mode dengan kontras memadai.
- Tipografi Inter atau system sans, ikon Lucide, border halus, tanpa gradien dekoratif. Gunakan badge seperlunya untuk status dan urgensi; warna bukan satu-satunya indikator.
- Komponen: Sidebar, Resizable, ScrollArea, Tabs, Command/Combobox, Button, Input, Checkbox, Textarea, Sheet/Dialog, Table, DropdownMenu, Tooltip, Badge, Skeleton, Toast, AlertDialog, Pagination.
- Semua halaman menyediakan loading, empty, error dan forbidden state. Aksi kirim/disposisi menampilkan validasi, konfirmasi ringkas, pending state dan hasil nyata. Preview PDF tidak memuat URL publik.
- Keyboard navigation, visible focus, label form, aksesibilitas WCAG 2.2 AA sebagai target; UI berbahasa Indonesia dan tanggal WIB. Tidak menggunakan data dummy pada build produksi.

## 07. Model data konseptual

Gunakan BIGINT internal dan UUID publik untuk resource utama; UUID tidak menggantikan authorization. FK, indeks, unique constraint, transaksi dan snapshot metadata wajib. Skema berikut adalah dasar migration, bukan DDL final.

| Entitas | Field inti / relasi |
|---|---|
| users, units, positions, position_assignments | users: id, uuid, name, email, active; units: parent_id; positions: unit_id; assignments: user_id, position_id, start_at, end_at. |
| roles, permissions, role mappings | Gunakan schema package RBAC; cakupan unit dan jabatan melalui policy/assignment. |
| letters | uuid, created_by, origin_type, external_sender, sender_snapshot, number, letter_date, subject, body, category_id, priority, confidentiality, status, thread_id, reply_to_id, sent_at. |
| letter_deliveries | letter_id, actor_id, kind (direct/distribution/forward/disposition), parent_delivery_id, note, created_at, idempotency_key. |
| letter_recipients | delivery_id, user_id, role (to/cc), position_snapshot, delivered_at, read_at; unique(delivery_id,user_id). |
| letter_mailboxes | letter_id, user_id, folder metadata, archived_at, starred_at; unique(letter_id,user_id); akses berasal dari delivery/otorisasi, bukan mailbox saja. |
| letter_attachments | letter_id, storage_key, original_name, mime, size, checksum, scan_status, uploaded_by. |
| letter_registrations | letter_id, unit_id, register_type, agenda_number, received_at, registered_by; unique agenda per unit/jenis/tahun. |
| letter_categories, letter_sequences | Master klasifikasi; sequence unit/jenis/tahun, counter dan pola nomor. |
| dispositions | letter_id, created_by, parent_recipient_id (nullable), instruction, creator_snapshot, issued_at, uuid. |
| disposition_recipients | disposition_id, delivery_recipient_id, user_id, position_snapshot, instruction, status, due_at, read_at, completed_at. |
| disposition_actions, disposition_recipient_actions | Master kode/nama/active; pivot recipient_id, action_id, action_snapshot, other_text. |
| disposition_responses, disposition_attachments | recipient_id, created_by, body, submitted_at, review_note, reviewed_by, reviewed_at; lampiran mengacu response_id dan private storage. |
| audit_logs, notifications, outbox_events | Actor, aksi, resource, metadata aman, timestamp; notifikasi per user; outbox event dengan event_id, status, attempts. |

### Relasi dan konsistensi
Letter 1:N Delivery; Delivery 1:N Recipient; Letter 1:N Attachment dan Registration; Letter 1:N Disposition; Disposition 1:N DispositionRecipient; Recipient N:M Action; Recipient 1:N Response; Response 1:N Attachment. Disposition lanjutan mengacu pada penugasan induk. Saat disposisi dibuat, delivery surat dan penugasan dibuat atomik; satu dokumen tetap dapat diterima melalui beberapa jalur sah tanpa menduplikasi file. Indeks pada user_id + delivered_at, read_at, status + due_at, unit_id + agenda/tahun, dan letter_id pada seluruh relasi.

## 08. Arsitektur, keamanan dan operasional

| Layer | Pilihan teknis |
|---|---|
| Aplikasi | Laravel versi stabil yang kompatibel dengan lingkungan, Vue 3 Composition API + TypeScript, Inertia.js, Tailwind CSS, shadcn-vue. |
| Database dan queue | MySQL/MariaDB; Redis untuk queue/cache, worker persisten dan scheduler. |
| Realtime | Laravel Reverb + Echo, private user channel. Event hanya membawa ID dan metadata minimal; detail diambil dengan policy. |
| Dokumen | Private Laravel Storage, PDF.js; download via controller terotorisasi atau URL singkat yang aman; scan file sebelum tersedia. |
| Infrastruktur | Nginx + PHP-FPM di aaPanel; HTTPS/WSS, Supervisor/systemd untuk queue & Reverb, backup dan monitoring. |

### Rute dan event konseptual
`GET /letters/inbox`, `/letters/sent`, `/letters/{uuid}`; `POST /letters`, `PATCH /letters/{uuid}` (draft), `POST /letters/{uuid}/send`, `/read`, `/forward`, `/reply`, `/archive`; `POST /officer/registrations`, `/officer/registrations/{id}/distribute`; `POST /letters/{uuid}/dispositions`, `/disposition-recipients/{id}/responses`, `/review`, `/delegate`; `GET /attachments/{uuid}`, `/dispositions/{uuid}/print`, `/notifications`. Semua mutasi membutuhkan CSRF, validasi server dan policy; request duplikat ditangani idempoten. Event: `LetterDelivered`, `LetterRead`, `DispositionAssigned`, `DispositionResponded`, `DispositionReviewed`.

### Non-functional requirements (target awal)
- NFR-01 Security: HTTPS, password hashing bawaan Laravel, rate limit login/mutasi, CSRF, sanitasi rich text, policy deny-by-default dan perlindungan IDOR. Admin aplikasi tidak otomatis memiliki akses isi surat. Akses operator infrastruktur dibatasi dan diaudit secara operasional.
- NFR-02 File: PDF utama; lampiran tambahan PDF/DOCX/XLSX/JPG/PNG sesuai allowlist. Batas awal usulan 20 MB per file dan 50 MB per surat (dapat dikonfigurasi). Validasi MIME/signature, nama aman, penyimpanan karantina hingga lolos scan, tolak executable dan file terenkripsi yang tak dapat dipindai.
- NFR-03 Performa: target p95 halaman daftar ≤ 2 detik dan notifikasi ≤ 3 detik pada uji awal 100 sesi aktif, 50.000 surat dan jaringan normal; ukuran beban wajib disepakati dan dibuktikan lewat load test. Paginate, hindari N+1, proses PDF/ekspor berat asynchronous.
- NFR-04 Reliability: database sebagai sumber kebenaran. Broadcast setelah commit via outbox/queue, retry dan dedup; jika WebSocket gagal, Inbox dapat di-refresh/reconcile. Jangan menyatakan surat gagal hanya karena push gagal.
- NFR-05 Backup: backup database dan file secara konsisten, terenkripsi, offsite, uji restore berkala. Target awal RPO 24 jam dan RTO 4 jam; retensi mengikuti kebijakan fakultas yang belum ditetapkan.
- NFR-06 Audit/privacy: catat akses dan mutasi penting secara append-only di level aplikasi; batasi isi log (tanpa token, password, isi surat rahasia). Akses log berdasarkan kebutuhan. Jadwal retensi dan legal hold harus ditetapkan sebelum penghapusan permanen diaktifkan.

## 09. Delivery plan, pengujian dan keputusan terbuka

| Tahap | Deliverable / exit criteria |
|---|---|
| 1. Foundation | Starter kit, layout Mail, login, master data, permission, CI; uji isolasi unit. |
| 2. Core mail | Compose/draft, direct send, Inbox/Sent, file dan read receipt; uji multi-recipient dan idempotensi. |
| 3. Officer | Registrasi, nomor agenda, distribusi, pencarian/register; uji concurrency nomor agenda. |
| 4. Disposisi | Form sesuai lembar fisik, tindakan per penerima, delegasi, response, review, print PDF. |
| 5. Hardening & pilot | Real-time, audit, archive, security/load test, backup-restore, UAT dengan Officer/pimpinan/user. |
| 6. Enhancement | P1/P2 setelah hasil pilot dan persetujuan kebijakan. |

### Definition of Done (MVP)
- Semua FR P0 lulus feature test dan UAT; skenario A→B langsung, Officer→Dekan, disposisi ke beberapa jabatan dan disposisi lanjutan berhasil end-to-end.
- Pengujian negatif: akun tidak aktif, akses surat unit lain, akses file langsung, channel WebSocket ilegal, eskalasi permission, file berbahaya, retry dan concurrent update ditolak/ditangani dengan benar.
- Uji browser desktop/mobile, keyboard, print PDF, unread per penerima, koneksi terputus, queue retry, backup restore dan rollback deployment.
- Tidak ada defect kritis/tinggi yang belum ditangani; migration, seed master tindakan, dokumentasi deployment, panduan pengguna dan handover tersedia. Pemilik produk menandatangani persetujuan UAT.

### Keputusan yang perlu disahkan sebelum implementasi produksi
| Topik | Default rancangan / hal yang perlu validasi |
|---|---|
| Penomoran | Nomor agenda otomatis; nomor resmi manual di MVP. Sahkan pola nomor per unit/jenis dan kewajiban nomor surat langsung. |
| Kewenangan disposisi | Permission berbasis jabatan; sahkan matriks hierarki/delegasi, akses tembusan dan perlakuan surat rahasia. |
| Cakupan Officer | Officer terbatas pada unit yang ditugaskan; sahkan mekanisme distribusi lintas unit. |
| Perubahan jabatan | Akses historis tidak berpindah otomatis; sahkan prosedur serah terima dan delegasi. |
| Status dan arsip | Verifikasi pemberi disposisi sebagai default; sahkan apakah beberapa tindakan cukup dengan konfirmasi baca/arsip. Retensi belum ditetapkan. |
| Tanda tangan | Otorisasi akun dan timestamp untuk MVP; TTE tersertifikasi dan alur persetujuan resmi di luar MVP. |
| Infrastruktur | Versi PHP/Laravel/Inertia/shadcn-vue, kapasitas server, SLA dan konfigurasi backup ditentukan saat technical kickoff. |

### Referensi
1. Lembar Disposisi Fakultas Hukum UNTAG Semarang, foto yang diberikan pengguna, 16 Desember 2026. Sumber field surat masuk, daftar tujuan, daftar tindakan dan catatan/instruksi.
2. Shadcn Vue — Mail Application: https://v3.shadcn-vue.com/examples/mail
3. Shadcn Vue — Resizable: https://www.shadcn-vue.com/docs/components/resizable
4. Laravel Official Starter Kits: https://laravel.com/starter-kits

Catatan: PRD ini merupakan rancangan produk, bukan kebijakan resmi fakultas. Penamaan aplikasi, target performa, batas file, prioritas rilis, dan fitur tambahan di luar lembar fisik adalah usulan yang perlu divalidasi. Tidak ada kode aplikasi yang telah diimplementasikan atau diuji melalui dokumen ini.
