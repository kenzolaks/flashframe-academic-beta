# FlashFrame Academic Beta

Demo gratis untuk pengumpulan kuliah. Source UI berasal dari FlashFrame terbaru; backend akademik terisolasi tanpa credential atau layanan bisnis.

Deploy Render Blueprint dari `render.yaml`, atau Web Service Docker, branch `main`, Free, Singapore, health check `/healthz`, auto-deploy On Commit. Port default 10000 mengikuti `PORT`. Tidak perlu database, disk, worker, environment secret, atau layanan berbayar.

Render memberi `RENDER_EXTERNAL_URL` otomatis. QR Gallery memakai origin HTTPS tersebut. Akses foto maksimal 30 menit setelah hasil disimpan, dan dapat berakhir lebih cepat saat layanan restart, redeploy, atau tidur. Unduh PNG/GIF/MP4 langsung ke perangkat. Salinan PNG dibuat di browser sebelum upload, sehingga tetap bisa diunduh bila server gagal. Saat layanan tidak aktif 15 menit, kunjungan berikutnya mengalami cold start sekitar satu menit.

Sesi terpisah per pengunjung, token acak 256 bit, Gallery tidak memiliki daftar publik, cookie HttpOnly/SameSite, batas request/storage, pemrosesan FFmpeg satu per satu, maksimum 18 frame dan 360 px untuk GIF/MP4. Tanpa background worker: proses media dipicu satu request setelah PNG tersedia; kegagalan animasi tidak menghilangkan PNG. Tidak ada audio. Tidak ada Midtrans, n8n, email, Drive, Sheets, Telegram atau admin.

Preview lokal terisolasi: `docker build -t flashframe-academic:beta .` lalu `docker run --rm -p 127.0.0.1:8100:10000 flashframe-academic:beta`. Preview ini tidak memakai volume atau port Commercial 8098.

Update source akademik pada repository ini lalu push ke main; Render memperbarui layanan dengan URL tetap. Penggantian nama service/domain tidak diperlukan untuk update. Jangan menyalin `.env`, DB, backup, foto atau riwayat Git dari repository lain.
