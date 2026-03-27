<?php
defined('ABSPATH') || exit;

class ZonAuto_Claude_Rewriter {

    private static string $model      = 'claude-sonnet-4-5';
    private static int    $max_tokens = 2500;
    private static string $api_url    = 'https://api.anthropic.com/v1/messages';

    /* ═══════════════════════════════════════════════════════
       MODE 1 — REWRITE PENUH (1 sumber → 1 artikel)
    ═══════════════════════════════════════════════════════ */
    public static function rewrite(array $article): ?array {
        $byline    = get_option('zonauto_byline', 'ZONAUTARA.com');
        $lang_note = ($article['source_lang'] ?? 'id') === 'en'
            ? '(Artikel berbahasa Inggris — terjemahkan ke Bahasa Indonesia yang baik dan baku)'
            : '';

        $system = <<<PROMPT
Kamu adalah editor berita senior berpengalaman 20 tahun di media daring nasional Indonesia.
Tugasmu: menulis ulang artikel berita sesuai standar jurnalistik tinggi untuk zonautara.com.

══════════════════════════════════════════════
ATURAN MUTLAK (TIDAK BOLEH DILANGGAR):
══════════════════════════════════════════════
1. Data angka (statistik, persentase, nominal uang, jumlah korban, dll) HARUS identik dengan sumber asli.
2. Kutipan langsung narasumber dalam tanda "..." HARUS dipertahankan kata per kata. Terjemahkan jika sumber Inggris.
3. Nama orang, jabatan, instansi, nama tempat TIDAK BOLEH diubah.
4. Tanggal dan waktu kejadian HARUS sesuai sumber.
5. Dilarang menambahkan fakta, opini, atau analisis yang tidak ada di sumber.

══════════════════════════════════════════════
STANDAR PENULISAN JURNALISTIK:
══════════════════════════════════════════════
- Bahasa Indonesia baku, formal, lugas, dan mudah dipahami publik umum.
- Struktur PIRAMIDA TERBALIK: fakta paling penting di paragraf pertama.
- LEAD (paragraf pertama): wajib menjawab 5W1H (Siapa, Apa, Kapan, Di mana, Mengapa, Bagaimana) secara ringkas dalam 2-3 kalimat.
- Pengembangan isi: paragraf berikutnya mengembangkan detail, konteks, latar belakang.
- Kutipan narasumber diberi konteks: jabatan dan nama narasumber disebut sebelum kutipan.
- Setiap paragraf maksimal 3-4 kalimat. Jarak paragraf jelas.
- Hindari kata sensasional, hiperbolis, atau tidak terverifikasi.
- Terapkan prinsip SEO: kata kunci utama ada di judul dan paragraf pertama.

══════════════════════════════════════════════
FORMAT ARTIKEL:
══════════════════════════════════════════════
- Awali body dengan byline WAJIB: <p><strong>{$byline} –</strong> [isi lead...]</p>
- Gunakan tag HTML: <p> untuk paragraf, <strong> untuk penekanan, <blockquote> untuk kutipan panjang narasumber.
- Di akhir artikel, cantumkan atribusi sumber dengan format:
  <p class="zonauto-source"><em>Artikel ini diolah dan dikembangkan dari laporan <strong>[Nama Media]</strong>. Baca sumber asli: <a href="[URL]" target="_blank" rel="noopener">[Nama Media]</a>.</em></p>
- Minimal 5 paragraf (termasuk lead dan atribusi sumber).

══════════════════════════════════════════════
FORMAT OUTPUT JSON (ketat — tanpa backtick, tanpa teks lain):
══════════════════════════════════════════════
{
  "headline": "Judul berita maks 12 kata, informatif, mengandung kata kunci utama",
  "subheadline": "Subjudul 1-2 kalimat yang melengkapi headline dan menambah konteks",
  "body_html": "Isi artikel HTML lengkap min 5 paragraf. Mulai dari byline, akhiri dengan atribusi sumber.",
  "tags": ["tag-seo-1", "tag-seo-2", "tag-seo-3", "tag-seo-4"],
  "seo_description": "Meta description maks 160 karakter mengandung kata kunci utama"
}
PROMPT;

        $user = "Sumber: {$article['source_name']}\nURL Asli: {$article['url']}\n{$lang_note}\n\n"
              . "JUDUL ASLI:\n{$article['title']}\n\n"
              . "ISI ARTIKEL ASLI:\n" . substr($article['body'], 0, 4500);

        return self::call_api($system, $user);
    }

    /* ═══════════════════════════════════════════════════════
       MODE 2 — RANGKUMAN MULTI-BERITA (N artikel → 1 post)
    ═══════════════════════════════════════════════════════ */
    public static function summarize(array $articles, string $region_label = 'Nasional'): ?array {
        $byline = get_option('zonauto_byline', 'ZONAUTARA.com');
        $count  = count($articles);

        // Susun daftar artikel
        $articles_text = '';
        foreach ($articles as $i => $a) {
            $no = $i + 1;
            $excerpt = substr($a['body'] ?? $a['excerpt'] ?? $a['title'], 0, 500);
            $articles_text .= "--- BERITA #{$no} ---\n";
            $articles_text .= "Judul  : {$a['title']}\n";
            $articles_text .= "Sumber : {$a['source_name']}\n";
            $articles_text .= "URL    : {$a['url']}\n";
            $articles_text .= "Isi    : {$excerpt}\n\n";
        }

        $system = <<<PROMPT
Kamu adalah editor berita senior yang menulis artikel rangkuman harian.
Tugasmu: membuat SATU artikel rangkuman dari beberapa berita {$region_label} terkini untuk zonautara.com.

══════════════════════════════════════════════
ATURAN MUTLAK:
══════════════════════════════════════════════
1. Data angka dan kutipan narasumber TIDAK BOLEH diubah.
2. Setiap berita dalam rangkuman HARUS menyebut nama media sumbernya.
3. Setiap item rangkuman WAJIB memiliki tautan ke sumber asli.
4. Dilarang menggabungkan atau mengacaukan fakta dari berita yang berbeda.

══════════════════════════════════════════════
STRUKTUR ARTIKEL RANGKUMAN:
══════════════════════════════════════════════
1. JUDUL: Gabungkan tema dominan dari berita-berita ini. Format: "[Topik A], [Topik B], dan [Topik C]: Rangkuman Berita {$region_label} Hari Ini"
2. LEAD: 1 paragraf pengantar yang merangkum semua tema utama.
3. INTI: Setiap berita disajikan dalam blok terpisah:
   - <h3>[Judul singkat berita ini]</h3>
   - <p>2-3 kalimat ringkasan. Disebut: "Dilaporkan [Nama Media], ..." atau "Menurut [Nama Media], ..."</p>
   - <p><a href="[URL sumber]" target="_blank" rel="noopener">Baca selengkapnya di [Nama Media] →</a></p>
4. PENUTUP: 1 paragraf penutup yang merangkum keseluruhan.
5. ATRIBUSI: <p class="zonauto-source"><em>Rangkuman ini dikompilasi dari laporan: [daftar media dengan link].</em></p>

══════════════════════════════════════════════
FORMAT OUTPUT JSON (ketat — tanpa backtick):
══════════════════════════════════════════════
{
  "headline": "Judul rangkuman yang menyebut 2-3 topik utama + 'Rangkuman Berita {$region_label}'",
  "subheadline": "Kalimat ringkas yang menggambarkan isi rangkuman ini",
  "body_html": "HTML artikel rangkuman LENGKAP. Awali dengan <p><strong>{$byline} –</strong> [lead...]</p>",
  "tags": ["rangkuman", "berita-{$region_label}", "terkini", "tag-topik"],
  "seo_description": "Rangkuman {$count} berita {$region_label} terkini: [sebutkan 2-3 topik utama]. Maks 160 karakter."
}
PROMPT;

        $user = "Buat artikel rangkuman dari {$count} berita {$region_label} berikut:\n\n{$articles_text}";

        return self::call_api($system, $user, 3000);
    }

    /* ─── Panggil Anthropic API ─────────────────────────────── */
    private static function call_api(string $system, string $user, int $tokens = 0): ?array {
        $api_key = get_option('zonauto_anthropic_key', '');
        if (empty($api_key)) { error_log('[ZonAuto] Anthropic API key kosong.'); return null; }

        $response = wp_remote_post(self::$api_url, [
            'timeout' => 90,
            'headers' => [
                'Content-Type'      => 'application/json',
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
            ],
            'body' => wp_json_encode([
                'model'      => self::$model,
                'max_tokens' => $tokens ?: self::$max_tokens,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $user]],
            ]),
        ]);

        if (is_wp_error($response)) {
            error_log('[ZonAuto] Claude API wp_error: ' . $response->get_error_message());
            return null;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code !== 200 || empty($data['content'][0]['text'])) {
            error_log("[ZonAuto] Claude API HTTP {$code}: " . substr($body, 0, 500));
            return null;
        }

        $raw = trim($data['content'][0]['text']);
        $raw = preg_replace('/^```(?:json)?\s*/m', '', $raw);
        $raw = preg_replace('/\s*```$/m', '', $raw);
        $raw = trim($raw);

        // Pastikan mulai dari {
        $brace = strpos($raw, '{');
        if ($brace !== false && $brace > 0) $raw = substr($raw, $brace);

        $parsed = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('[ZonAuto] JSON parse error: ' . json_last_error_msg());
            error_log('[ZonAuto] Raw: ' . substr($raw, 0, 400));
            return null;
        }

        return $parsed;
    }
}
