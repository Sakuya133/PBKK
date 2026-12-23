# Rencana Implementasi TIKETIN

Acuan: `docs/modul/PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf` (PRD v1.0, 2 Desember 2026). Framework CodeIgniter 4, MySQL/MariaDB, Bootstrap 5.

## 1. Fitur MVP: ID kebutuhan → modul

| Modul | Kebutuhan PRD | Prioritas | Rencana |
| --- | --- | --- | --- |
| Authentication | FR-001 registrasi, FR-002 login, FR-003 logout, FR-006 RBAC | High | Dikerjakan |
| Authentication | FR-004 lupa dan reset password | Medium, di luar MVP (PRD 15.1) | Tidak dikerjakan |
| User Management | FR-005 kelola akun, FR-007 aktif/nonaktif | High, Medium | Dikerjakan |
| Event Management | FR-008 sampai FR-017 (tambah, ubah, arsip/hapus, poster, kategori, jadwal, lokasi, status publikasi, daftar, pencarian dan filter) | High, Medium | Dikerjakan |
| Ticket Management | FR-018 sampai FR-025 (kategori tiket, harga, kuota, periode jual, maks pembelian, sisa tiket, tutup saat habis, aktif/nonaktif) | High, Medium | Dikerjakan |
| Booking | FR-026 sampai FR-035 (detail acara, pilih tiket dan jumlah, total otomatis, data pemesan, nomor booking, simpan, batas bayar, kedaluwarsa, riwayat) | High | Dikerjakan |
| Payment | FR-036 sampai FR-043 (tagihan, transaksi, gateway, notifikasi, validasi callback, status otomatis, histori, gagal/kedaluwarsa) | High, Medium | Dikerjakan. Gateway berupa simulator buatan sendiri |
| Payment | FR-044 bukti transaksi | Medium | Dikerjakan (halaman bukti cetak) |
| E-Ticket | FR-045 sampai FR-049, FR-051 (terbit setelah lunas, kode unik, QR, tampil di akun, PDF, info acara) | High | Dikerjakan |
| E-Ticket | FR-050 kirim e-ticket lewat email | Medium | Tidak dikerjakan (butuh SMTP) |
| QR Validation | FR-052 sampai FR-059 (login petugas, scan, cek keaslian, pembayaran, penggunaan, ubah ke Used, tolak ulang, catat waktu) | High | Dikerjakan |
| QR Validation | FR-060 rekap kehadiran | Medium | Dikerjakan |
| Reporting | FR-061 sampai FR-067 (7 laporan, PDF dan Excel), FR-068 dashboard statistik | High | Dikerjakan |
| Non-fungsional | NFR-002 sampai NFR-007, NFR-009 sampai NFR-011, NFR-013, NFR-015 | | Dikerjakan (lihat bagian Keamanan di laporan) |

## 2. Aturan bisnis dari PRD yang dipakai

- Stok tersedia = Kuota − Reserved − Sold (PRD 8.4). Reserved naik saat booking, turun saat kedaluwarsa atau batal, berpindah ke Sold saat lunas.
- Total = (Harga × Jumlah) + Biaya admin − Diskon (PRD 11.1). Biaya admin Rp5.000 per booking dan diskon Rp0 (dari contoh PRD, dapat diatur di `.env`).
- Batas bayar 15 menit, dapat dikonfigurasi (PRD 17).
- Status booking: Pending, Paid, Expired, Cancelled, Refunded. Status pembayaran: Pending, Paid, Failed, Expired, Refunded. Status tiket: Valid, Used, Cancelled.
- Satu booking boleh punya beberapa percobaan pembayaran, hanya satu yang sukses (PRD 8.3).
- QR berisi token acak, bukan nomor urut. Check-in atomik. Callback: cek tanda tangan, referensi, nominal, transisi status, idempotensi, simpan log (PRD 11.4 dan 11.5).
- Organizer dan Officer hanya mengakses acara miliknya atau yang ditugaskan (PRD 3).

## 3. Tabel (13, sesuai PRD 8)

`roles`, `users`, `event_categories`, `events`, `ticket_categories`, `bookings`, `booking_items`, `payments`, `e_tickets`, `check_ins`, `payment_logs`, `activity_logs`, `event_officers`.

Kolom tambahan di luar daftar PRD (dicatat di laporan): `users.deleted_at`, `events.deleted_at`, `bookings.buyer_name/buyer_email/buyer_phone` (FR-030), `booking_items.attendees` (nama peserta per tiket, JSON), `payments.payment_url` tidak dipakai.

## 4. Route

| Area | Route | Filter |
| --- | --- | --- |
| Publik | `GET /`, `GET /events`, `GET /events/{slug}`, `GET /login`, `GET /register`, `POST /auth/login`, `POST /auth/register`, `POST /logout` | tanpa |
| Gateway simulator | `GET /gateway/{ref}`, `POST /gateway/{ref}/pay` | tanpa (referensi acak) |
| Webhook | `POST /webhooks/payment` | tanpa sesi dan tanpa CSRF, dilindungi tanda tangan |
| Akun | `GET/POST /profile`, `POST /profile/password` | `auth` |
| Customer | `/customer/dashboard`, `/customer/bookings` (GET, POST), `/customer/bookings/{code}`, `.../cancel`, `.../receipt`, `POST /customer/payments`, `/customer/tickets`, `/customer/tickets/{code}/pdf` | `role:customer` |
| Pengelola | `/admin/dashboard`, `/admin/events` (+ tiket, petugas), `/admin/bookings`, `/admin/payments`, `/admin/etickets`, `/admin/checkins`, `/admin/reports` | `role:admin,organizer` |
| Khusus admin | `/admin/users`, `/admin/event-categories`, `/admin/activity-logs`, `/admin/settings` | `role:admin` |
| Petugas | `/officer/checkin`, `/officer/checkin/{eventId}`, `POST /officer/checkin/{eventId}/scan` | `role:officer,organizer,admin` |

Aksi ubah data memakai POST (form HTML tidak bisa PUT/DELETE). PRD menulis PUT dan DELETE, ini dicatat di Catatan Implementasi.

## 5. Urutan pengerjaan dan commit

1. Fondasi: Docker, CI4, konfigurasi, aset lokal, migration 13 tabel, helper, tema.
2. Authentication, RBAC, manajemen pengguna, log aktivitas.
3. Event dan kategori acara, poster aman, petugas acara.
4. Kategori tiket dan kuota.
5. Katalog publik, booking, reservasi stok, kedaluwarsa, `tiketin:expire`.
6. Pembayaran: simulator gateway, webhook, verifikasi manual.
7. E-ticket, QR, halaman Tiket Saya, PDF.
8. Check-in petugas dan rekap kehadiran.
9. Dashboard dan laporan (PDF, Excel).
10. Seeder dan poster.
11. PHPUnit, Playwright, bukti terminal, dokumentasi, Notion.

## 6. Keputusan yang berbeda dari PRD

- PRD menyarankan Service Layer. Atas permintaan kelompok, logika ditulis langsung di controller dan model dengan komentar, tanpa service layer.
- PRD memberi warna biru (#123B72, #2563EB). Atas permintaan kelompok, tema memakai merah marun, krem, dan emas.
