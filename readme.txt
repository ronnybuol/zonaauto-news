=== ZonAuto News ===
Contributors: zonautara
Tags: auto-post, news, scraping, rss, claude-ai, facebook
Requires at least: 6.2
Requires PHP: 8.0
Stable tag: 3.4.0-rc.2
License: GPLv2 or later

Plugin otomasi berita: scraping RSS → rewrite Claude AI → auto-post WordPress & Facebook.

== Deskripsi ==

ZonAuto News adalah plugin WordPress untuk zonautara.com yang secara otomatis:
1. Mengambil berita terbaru dari RSS feed media terpercaya (Sulawesi Utara, Nasional, Global)
2. Menulis ulang artikel menggunakan Claude AI sesuai standar jurnalistik
3. Membuat rangkuman beberapa berita menjadi satu post
4. Memposting otomatis ke WordPress dan Facebook Page

== Cara Install (Langkah per Langkah) ==

=== METODE A — Upload via Dashboard WordPress (Paling Mudah) ===

1. Download file zonauto-news.zip
2. Login ke WordPress Admin: yourdomain.com/wp-admin
3. Klik menu Plugins → Add New Plugin
4. Klik tombol Upload Plugin (di bagian atas)
5. Klik Choose File → pilih zonauto-news.zip
6. Klik Install Now → tunggu selesai
7. Klik Activate Plugin
8. Menu "ZonAuto News" akan muncul di sidebar kiri WordPress

=== METODE B — Upload via FTP / cPanel File Manager ===

1. Extract file zonauto-news.zip
2. Upload folder "zonauto-news" ke: /wp-content/plugins/
   (via FTP client seperti FileZilla, atau cPanel File Manager)
3. Di WordPress Admin → Plugins → cari "ZonAuto News" → klik Activate

== Pembaruan dari versi 3.3.1 ==

Backup database dan folder plugin. Gunakan ZIP dengan folder akar zonauto-final (sesuaikan jika nama folder produksi berbeda). Pilih Replace current with uploaded pada dashboard WordPress. Jangan uninstall atau menghapus tabel database.

Direct Syndication: buka ZonAuto News > Direct Syndication; pilih kategori siaran-pers dan author APOC Wire; simpan dengan jadwal dan auto-publish nonaktif; klik Impor satu draft. Verifikasi isi, gambar <= 300.000 byte, label, robots, kategori, dan log. Uji regresi Rewrite/Rangkuman sebelum mengaktifkan jadwal. Gambar inline tetap menggunakan URL sumber. Pemisahan blok homepage khusus tema dan Google News Sitemap perlu verifikasi lokal.

== Konfigurasi Awal ==

Setelah plugin aktif, ikuti langkah ini:

1. MASUK KE PENGATURAN
   Klik menu "ZonAuto News" → "Pengaturan" di sidebar WordPress

2. ISI ANTHROPIC API KEY
   - Buka: https://console.anthropic.com
   - Login → API Keys → Create Key
   - Copy key dan paste di kolom "Anthropic API Key"

3. ISI FACEBOOK (OPSIONAL)
   - Buka: https://developers.facebook.com/tools/explorer/
   - Generate token dengan permission: pages_manage_posts
   - Tukar ke long-lived token (panduan di bawah)
   - Isi Facebook Page Token dan Page ID
   - Klik "Verifikasi Token" untuk memastikan valid
   - Centang "Aktifkan posting otomatis ke Facebook"

4. ATUR PENGATURAN POSTING
   - Status Post: pilih "Langsung Publish" atau "Draft"
   - Interval: setiap berapa menit berjalan otomatis
   - Maks artikel per sumber: 3 direkomendasikan

5. ATUR BYLINE & DISCLAIMER
   - Byline default: ZONAUTARA.com
   - Disclaimer sudah terisi default, bisa diubah

6. SIMPAN PENGATURAN

7. CEK SUMBER BERITA
   Klik "Sumber Berita" → semua media Sulut, Nasional, Global sudah ada
   Bisa tambah sumber baru, nonaktifkan yang tidak diinginkan

8. TEST RUN MANUAL
   Klik "Dashboard" → klik "Jalankan Rewrite" untuk test pertama

== Mendapatkan Facebook Long-Lived Token ==

Token biasa dari Graph API Explorer hanya berlaku 1 jam.
Untuk token yang tahan lama (60 hari), ikuti ini:

LANGKAH 1 - Buat App di Meta Developer:
  → developers.facebook.com → My Apps → Create App
  → Pilih: Other → Business → isi nama → Create

LANGKAH 2 - Buka Graph API Explorer:
  → developers.facebook.com/tools/explorer
  → Pilih App Anda → Generate Access Token
  → Centang: pages_manage_posts, pages_read_engagement
  → Generate Token → copy token ini (SHORT TOKEN)

LANGKAH 3 - Tukar ke Long-Lived Token:
  Buka URL ini di browser (ganti nilai yang sesuai):
  https://graph.facebook.com/v19.0/oauth/access_token
    ?grant_type=fb_exchange_token
    &client_id=APP_ID
    &client_secret=APP_SECRET
    &fb_exchange_token=SHORT_TOKEN
  
  APP_ID dan APP_SECRET ada di: Meta Developer → Settings → Basic

LANGKAH 4 - Ambil Page Access Token permanen:
  https://graph.facebook.com/v19.0/me/accounts?access_token=LONG_LIVED_TOKEN
  
  Dari hasil JSON, cari halaman Anda → copy nilai "access_token"
  Ini adalah PAGE ACCESS TOKEN yang tidak ada expiry-nya.

LANGKAH 5 - Ambil Page ID:
  Dari hasil JSON di Langkah 4, lihat nilai "id" pada halaman Anda.
  Atau: Buka halaman Facebook → About → scroll ke bawah → "Page ID"

== Cara Kerja Otomatis ==

Plugin menggunakan WP-Cron (penjadwal bawaan WordPress).

Mode REWRITE (setiap X menit, sesuai pengaturan):
  → Ambil berita baru dari semua sumber aktif
  → Filter duplikat (tidak post berita yang sama dua kali)
  → Kirim ke Claude AI untuk ditulis ulang sesuai standar jurnalistik
  → Post ke WordPress (dengan byline + disclaimer)
  → Post ke Facebook (jika diaktifkan)

Mode RANGKUMAN (setiap 60 menit):
  → Kumpulkan berita-berita baru dari semua sumber
  → Kirim ke Claude AI untuk dijadikan satu artikel rangkuman
  → Setiap item rangkuman punya link ke sumber asli
  → Post ke WordPress dan Facebook

== Catatan Penting ==

TENTANG WP-CRON:
WordPress WP-Cron berjalan hanya saat ada pengunjung website.
Jika traffic zonautara.com rendah di jam tertentu, cron mungkin
terlambat berjalan. Untuk memastikan tepat waktu, tambahkan
real cronjob di cPanel:

  */30 * * * * wget -q -O /dev/null "https://zonautara.com/wp-cron.php?doing_wp_cron" > /dev/null 2>&1

TENTANG KONTEN:
- Data angka dan kutipan narasumber TIDAK diubah oleh Claude AI
- Credit sumber selalu dicantumkan di setiap artikel
- Disclaimer AI dicantumkan di bagian bawah setiap artikel
- Editor tetap bertanggung jawab atas konten yang dipublish

== Changelog ==

= 1.0.0 =
* Rilis pertama
* Fitur: Rewrite artikel via Claude AI
* Fitur: Rangkuman multi-berita
* Fitur: Auto-post ke Facebook Page
* Fitur: Manajemen sumber berita dari dashboard
* Fitur: 15 sumber default (6 Sulawesi Utara, 6 Nasional, 3 Global)
* Fitur: Deduplication otomatis
* Fitur: Log & monitoring di dashboard
