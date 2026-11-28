# Changelog — ZonAuto News

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.0.0/).

---

## [3.4.0-rc.3] — 2026-11-28

- Gunakan paragraf bold untuk subjudul Direct Syndication, bukan H2.
- Bersihkan penanda dekoratif pada subjudul tanpa mengubah isi artikel.
- Pertahankan konfigurasi dan batas featured image 300 KB.

## [3.4.0-rc.2] — 2026-11-28

- Bersihkan tanda kurung siku pada judul siaran pers.
- Normalisasi subjudul menjadi H2.
- Hapus gambar pertama di body hanya jika sama dengan featured image yang berhasil diimpor.
- Pindahkan keterangan konten berbayar ke footer sumber.
- Tidak mengubah draft yang sudah ada, konfigurasi atau tabel database.
- Paket update menggunakan folder produksi zonauto-final.

## [3.4.0-rc.1] — 2026-11-28

### Ditambahkan
- Direct Syndication untuk APOC Wire, jalur terpisah dari Rewrite dan Rangkuman.
- RSS full-text content:encoded, featured image maksimal 300.000 byte, label berbayar, sponsored links, noindex opsional.
- Konfigurasi kategori, author, jadwal 15 menit, impor satu draft, pencatatan dan retry gambar manual.
- Tidak ada migrasi tabel atau penghapusan konfigurasi lama. Fitur baru nonaktif secara default.

### Catatan pengujian
- Memerlukan WordPress 6.2+, PHP 8.0+, SimpleXML, GD atau ImageMagick.
- Uji di staging sebelum produksi; pengaturan tema, plugin SEO dan feed aktual harus diverifikasi.
- Dukungan awal satu mitra APOC Wire; pengelolaan mitra tambahan belum tersedia.

---

## [3.3.1] — 2026-03-27

### Diperbaiki
- **Byline bold** — `<strong>ZONAUTARA.com –</strong>` konsisten di setiap artikel
- **Artikel lengkap** — tidak terpotong di tengah; max_tokens dinaikkan ke 3000
- **Baris sumber italic + link** — `<em>Diolah dari laporan <a href="URL">Media</a>.</em>`
- **Post-processing PHP** — `fix_byline()` dan `fix_source_line()` memaksa format benar
- **1 focus keyword** — harus ada di judul dan di tag pertama
- **Maksimal 3 tag** per artikel

### Diubah
- Featured image: ambil langsung dari URL sumber tanpa editing
- Caption foto: "Foto: [Nama Media]"
- `class-image-generator.php` dikosongkan (return null)

---

## [3.3.0] — 2026-03-25

### Ditambahkan
- Kustomisasi Prompt AI dari dashboard (Pengaturan → ✏️ Kustomisasi Prompt AI)
- Variabel: `{{BYLINE}}`, `{{REGION}}`, `{{COUNT}}`, `{{DATE}}`
- Tombol reset ke prompt default

---

## [3.2.0] — 2026-03-25

### Ditambahkan
- Toggle aktif/nonaktif Rangkuman di Pengaturan
- Status rangkuman tampil di Dashboard

---

## [3.1.1] — 2026-03-25

### Diubah
- Judul Rangkuman menyertakan tanggal Bahasa Indonesia
- Baris "Dikompilasi dari..." dihapus dari akhir artikel

---

## [3.1.0] — 2026-03-25

### Ditambahkan
- Multi AI Provider: Claude, GPT-4o, Gemini + pilihan model
- Tujuan posting: WordPress saja / Facebook saja / Keduanya
- Jadwal fleksibel terpisah untuk Rewrite & Rangkuman
- Mode Uji Coba di Dashboard
- 29 sumber RSS default (20 Nasional, 3 Global, 6 Sulut)

### Diperbaiki
- Bug utama: sumber berita tidak tersimpan (mismatch kolom `credibility`)
- Boot pattern dikembalikan ke pola v1.1 yang terbukti bekerja

---

## [1.1.0] — 2026-03-23

### Ditambahkan
- Rangkuman per region (Nasional & Sulut) terpisah
- Interval rangkuman bisa diatur terpisah
- Mode Uji Coba di dashboard
- Featured image via GD library PHP

---

## [1.0.0] — 2026-03-22

### Rilis Pertama
- Scraping RSS + Rewrite via Claude AI
- Rangkuman multi-berita
- Auto-post ke WordPress dan Facebook Page
- Dashboard admin, log, monitoring
- Deduplikasi via SHA-256
- WP-Cron scheduling
