# FlashFrame — Color Pop V2 Public Presentation

URL publik: https://flashframe-academic-beta.vercel.app — Vercel Hobby, FlashFrame Studio. Repository privat ini terhubung ke production branch `main`; push berikutnya memakai URL yang sama.

Presentasi publik untuk pengumpulan tugas, menggunakan source frontend dan aset Color Pop existing. Harga katalog Basic Rp15.000, Motion Rp20.000, Premium Rp25.000. Pembayaran tidak terhubung pada deployment statis ini; tidak ada transaksi lunas palsu, invoice, akun admin, database bisnis, n8n, email, Telegram, Drive, Sheets atau Hermes di Vercel. QRIS Midtrans Sandbox beserta integrasi bisnis tetap berada pada Commercial Kiosk terpisah dan tidak diubah.

## Arsitektur

- Situs statis HTTPS. Jalankan `npm run build`; output yang dipublikasikan hanya `dist/` melalui `vercel.json`.
- Kamera, frame 2–6 pose, retake, filter/stiker/teks, PNG/GIF dan MP4 diproses di browser. Konfigurasi Docker/Render akademik lama diarsipkan pada project induk. Sumber PHP fallback tidak dipublikasikan oleh build statis; Commercial lokal tetap memakai Docker aslinya.
- Registrasi nama, email, nomor HP dan consent divalidasi lokal. Data tidak dikirim ke backend atau penyedia layanan bisnis.
- Foto tidak diunggah. Galeri disimpan di IndexedDB browser yang sama, maksimal 30 menit atau sampai data browser dihapus. Tautan galeri tidak memindahkan foto ke perangkat lain. Unduh hasil langsung.
- MP4 memakai WebCodecs H264 jika browser mendukung. Bila tidak, UI menyatakan batasannya dan PNG/GIF tetap tersedia. Video raw tidak memiliki audio atau dekorasi; Animated GIF memakai hasil editor.
- Kamera memerlukan izin pengguna dan HTTPS/localhost. Chrome/Edge terbaru direkomendasikan. Uji otomatis memakai kamera sintetis, bukan bukti webcam fisik.

## Penggunaan

Buka situs → Mulai Sesi → registrasi → pilih paket dengan harga normal → baca status pembayaran belum tersedia → Coba Kamera & Editor → pilih bingkai → foto/retake → edit → Simpan Foto/GIF/Video. Percobaan kamera bukan checkout/pembayaran dan tidak menghasilkan pesanan bisnis. Tidak memerlukan laptop pemilik layanan.

Pembaruan 21 November 2026: banner Academic Demo/Gratis/Rp0 di UI pelanggan dihapus; konfirmasi pembayaran lokal dihapus. Harga adalah katalog layanan, bukan tagihan untuk percobaan kamera. Galeri browser tidak menawarkan ZIP atau QR lintas perangkat. Tidak ada endpoint localhost, tunnel atau secret bisnis yang dihubungkan ke frontend publik.

## Keamanan dan batas

Tidak ada secret atau integrasi bisnis. `build-static.cjs` mengecualikan PHP, konfigurasi Apache, dan bundle lama dari output publik. Sumber deployment diaudit oleh `scripts/audit_academic_v2.cjs` pada project induk. Jangan menambahkan `.env`, database, foto pelanggan atau token akses ke repository. Dependensi encoder disimpan lokal dan lisensinya ada pada `public/commercial/vendor/`.

Vercel Hobby hanya untuk demonstrasi akademik/nonkomersial, bukan hosting kiosk komersial. Tidak memerlukan persistent disk atau worker.

## Verifikasi 20 November 2026

Alur HTTPS tanpa login diuji dengan kamera sintetis: capture, retake, editor teks, unduh PNG, dua GIF 12 frame, MP4 H264 12 frame tanpa audio, dan galeri mobile. Gallery menolak capability salah, browser lain, dan sesi kedaluwarsa. Rute admin/API bisnis/database/.env mengembalikan 404. Izin dan kualitas webcam fisik tetap bergantung perangkat pengunjung.
