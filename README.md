# FlashFrame Academic Demo — Color Pop V2

URL publik: https://flashframe-academic-beta.vercel.app — Vercel Hobby, FlashFrame Studio. Repository privat ini terhubung ke production branch `main`; push berikutnya memakai URL yang sama.

Demos akademik gratis untuk Vercel Hobby. Tidak ada pembayaran riil, akun admin, database bisnis, n8n, email, Telegram, Drive, Sheets atau Hermes bisnis di deployment ini.

## Arsitektur

- Situs statis HTTPS. Jalankan `npm run build`; output yang dipublikasikan hanya `dist/` melalui `vercel.json`.
- Kamera, frame 2–6 pose, retake, filter/stiker/teks, PNG/GIF dan MP4 diproses di browser. Konfigurasi Docker/Render akademik lama diarsipkan pada project induk. Sumber PHP fallback tidak dipublikasikan oleh build statis; Commercial lokal tetap memakai Docker aslinya.
- Nama panggilan opsional dan persetujuan pemrosesan lokal; tidak meminta email/HP asli.
- Foto tidak diunggah. Galeri disimpan di IndexedDB browser yang sama, maksimal 30 menit atau sampai data browser dihapus. Tautan galeri tidak memindahkan foto ke perangkat lain. Unduh hasil langsung.
- MP4 memakai WebCodecs H264 jika browser mendukung. Bila tidak, UI menyatakan batasannya dan PNG/GIF tetap tersedia. Video raw tidak memiliki audio atau dekorasi; Animated GIF memakai hasil editor.
- Kamera memerlukan izin pengguna dan HTTPS/localhost. Chrome/Edge terbaru direkomendasikan. Uji otomatis memakai kamera sintetis, bukan bukti webcam fisik.

## Penggunaan

Buka situs → Mulai Sesi → setujui pemrosesan lokal → pilih paket gratis → simulasi → pilih bingkai → foto/retake → edit → unduh PNG/GIF/MP4. Tidak memerlukan laptop pemilik layanan.

## Keamanan dan batas

Tidak ada secret atau integrasi bisnis. `build-static.cjs` mengecualikan PHP, konfigurasi Apache, dan bundle lama dari output publik. Sumber deployment diaudit oleh `scripts/audit_academic_v2.cjs` pada project induk. Jangan menambahkan `.env`, database, foto pelanggan atau token akses ke repository. Dependensi encoder disimpan lokal dan lisensinya ada pada `public/commercial/vendor/`.

Vercel Hobby hanya untuk demonstrasi akademik/nonkomersial, bukan hosting kiosk komersial. Tidak memerlukan persistent disk atau worker.

## Verifikasi 20 November 2026

Alur HTTPS tanpa login diuji dengan kamera sintetis: capture, retake, editor teks, unduh PNG, dua GIF 12 frame, MP4 H264 12 frame tanpa audio, dan galeri mobile. Gallery menolak capability salah, browser lain, dan sesi kedaluwarsa. Rute admin/API bisnis/database/.env mengembalikan 404. Izin dan kualitas webcam fisik tetap bergantung perangkat pengunjung.
