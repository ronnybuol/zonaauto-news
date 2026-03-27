<?php
defined('ABSPATH') || exit;

/**
 * ZonAuto_AI_Rewriter — mendukung Anthropic Claude, OpenAI GPT, Google Gemini
 * v3.3.1: byline bold, artikel lengkap, sumber italic+link, 1 focus keyword, max 3 tag
 */
class ZonAuto_AI_Rewriter {

    public static function get_models(): array {
        return [
            'anthropic' => [
                'claude-sonnet-4-5'         => 'Claude Sonnet 4.5 (Rekomendasi)',
                'claude-opus-4-5'           => 'Claude Opus 4.5 (Terbaik, lebih mahal)',
                'claude-haiku-4-5-20251001' => 'Claude Haiku 4.5 (Cepat & hemat)',
            ],
            'openai' => [
                'gpt-4o'       => 'GPT-4o (Rekomendasi)',
                'gpt-4o-mini'  => 'GPT-4o Mini (Hemat)',
                'gpt-4-turbo'  => 'GPT-4 Turbo',
            ],
            'gemini' => [
                'gemini-1.5-pro'   => 'Gemini 1.5 Pro (Rekomendasi)',
                'gemini-1.5-flash' => 'Gemini 1.5 Flash (Cepat & hemat)',
                'gemini-2.0-flash' => 'Gemini 2.0 Flash',
            ],
        ];
    }

    /* ══════════════════════════════════════════════════════════
       REWRITE — 1 artikel → 1 berita jurnalistik lengkap
    ══════════════════════════════════════════════════════════ */
    public static function rewrite(array $article): ?array {
        $byline    = get_option('zonauto_byline', 'ZONAUTARA.com');
        $lang_note = (($article['source_lang'] ?? 'id') === 'en')
            ? '(Artikel berbahasa Inggris — terjemahkan ke Bahasa Indonesia baku)'
            : '';
        $system = self::prompt_rewrite($byline);
        $user   = "Sumber: {$article['source_name']}\nURL Asli: {$article['url']}\n{$lang_note}\n\n"
                . "JUDUL ASLI:\n{$article['title']}\n\n"
                . "ISI ARTIKEL:\n" . substr($article['body'] ?? $article['excerpt'] ?? '', 0, 4500);

        $result = self::call($system, $user, 3000);
        if ($result) {
            // Post-processing: paksa byline bold dan baris sumber italic+link
            $result['body_html'] = self::fix_byline($result['body_html'] ?? '', $byline);
            $result['body_html'] = self::fix_source_line(
                $result['body_html'] ?? '',
                $article['source_name'],
                $article['url']
            );
        }
        return $result;
    }

    /* ══════════════════════════════════════════════════════════
       SUMMARIZE — N artikel → 1 rangkuman
    ══════════════════════════════════════════════════════════ */
    public static function summarize(array $articles, string $region_label = 'Nasional'): ?array {
        $byline = get_option('zonauto_byline', 'ZONAUTARA.com');
        $count  = count($articles);
        $list   = '';
        foreach ($articles as $i => $a) {
            $excerpt = substr($a['body'] ?? $a['excerpt'] ?? $a['title'], 0, 500);
            $list .= "--- BERITA #" . ($i + 1) . " ---\nJudul: {$a['title']}\nSumber: {$a['source_name']}\nURL: {$a['url']}\nIsi: {$excerpt}\n\n";
        }
        $system = self::prompt_summary($byline, $region_label, $count);
        $user   = "Buat artikel rangkuman dari {$count} berita {$region_label} berikut:\n\n{$list}";
        return self::call($system, $user, 3000);
    }

    /* ── Prompt loader ──────────────────────────────────────── */
    private static function prompt_rewrite(string $byline): string {
        $tpl = get_option('zonauto_prompt_rewrite', '');
        if (empty($tpl)) $tpl = self::default_prompt_rewrite();
        return str_replace('{{BYLINE}}', $byline, $tpl);
    }

    private static function prompt_summary(string $byline, string $region, int $count): string {
        $months_id = ['Januari','Februari','Maret','April','Mei','Juni',
                      'Juli','Agustus','September','Oktober','November','Desember'];
        $date_str  = (int)date('j') . ' ' . $months_id[(int)date('n') - 1] . ' ' . date('Y');

        $tpl = get_option('zonauto_prompt_summary', '');
        if (empty($tpl)) $tpl = self::default_prompt_summary();
        return str_replace(
            ['{{BYLINE}}', '{{REGION}}', '{{COUNT}}', '{{DATE}}'],
            [$byline,      $region,      (string)$count, $date_str],
            $tpl
        );
    }

    /* ── Default prompts ────────────────────────────────────── */

    public static function default_prompt_rewrite(): string {
        return <<<'PROMPT'
Kamu adalah editor berita senior berpengalaman 20 tahun di media daring nasional Indonesia.
Tugas: menulis ulang artikel berita sesuai standar jurnalistik tinggi untuk zonautara.com.

ATURAN MUTLAK (tidak boleh dilanggar):
1. Data angka (statistik, nominal, jumlah, persentase) HARUS identik dengan sumber asli.
2. Kutipan langsung narasumber HARUS dipertahankan kata per kata. Terjemahkan jika sumber Inggris.
3. Nama orang, jabatan, instansi, nama tempat TIDAK BOLEH diubah.
4. Dilarang menambahkan fakta atau opini yang tidak ada di sumber.
5. Artikel HARUS LENGKAP — jangan dipotong atau disingkat. Pembaca harus mendapat gambaran penuh.

STANDAR PENULISAN:
- Bahasa Indonesia baku, formal, lugas, mudah dipahami.
- Struktur piramida terbalik: fakta terpenting di lead.
- Lead (paragraf pertama) WAJIB menjawab 5W1H dalam 2-3 kalimat.
- Kembangkan detail, kutipan narasumber, konteks, dan latar belakang di paragraf berikutnya.
- Minimal 5 paragraf, tidak ada batas maksimum — tulis selengkap materi yang tersedia.
- Hindari kata sensasional atau hiperbolis.
- Terapkan SEO: satu kata kunci utama yang ada di judul, harus muncul di lead dan di tags.

FORMAT ARTIKEL:
- Awali body artikel WAJIB dengan byline bold: <p><strong>{{BYLINE}} –</strong> [isi lead...]</p>
- Gunakan tag HTML: <p> untuk paragraf, <strong> untuk penekanan, <blockquote> untuk kutipan panjang.
- Baris terakhir artikel WAJIB format italic dengan link nama media:
  <p class="zonauto-source"><em>Diolah dari laporan <a href="[URL_ARTIKEL_ASLI]" target="_blank" rel="noopener">[Nama Media]</a>.</em></p>

ATURAN TAGS:
- Hanya 3 tag: [kata_kunci_utama, topik_utama, kategori_umum]
- Kata kunci utama (tag pertama) HARUS sama dengan focus_keyword dan HARUS muncul di judul.

OUTPUT JSON (ketat — tanpa backtick, tanpa teks lain di luar JSON):
{"headline":"Judul maks 12 kata mengandung kata kunci utama","subheadline":"1-2 kalimat melengkapi headline","body_html":"HTML artikel lengkap min 5 paragraf","tags":["kata-kunci-utama","topik","kategori"],"focus_keyword":"kata kunci utama yang ada di judul","seo_description":"Meta description maks 160 karakter mengandung kata kunci"}
PROMPT;
    }

    public static function default_prompt_summary(): string {
        return <<<'PROMPT'
Kamu adalah editor berita senior untuk zonautara.com.
Tugas: buat SATU artikel rangkuman dari {{COUNT}} berita {{REGION}} terkini.

ATURAN:
1. Setiap berita HARUS menyebut nama media sumbernya.
2. Setiap berita WAJIB ada link klik ke sumber asli.
3. JANGAN cantumkan kalimat "Dikompilasi dari" atau sejenisnya di akhir.
4. Judul WAJIB menyertakan tanggal: {{DATE}}
5. Hanya 3 tag: [kata_kunci_utama, rangkuman, berita-{{REGION}}]

STRUKTUR:
- JUDUL: [Topik A], [Topik B]: Rangkuman Berita {{REGION}} {{DATE}}
- LEAD: <p><strong>{{BYLINE}} –</strong> Berikut rangkuman {{COUNT}} berita {{REGION}} terkini, {{DATE}}.</p>
- TIAP BERITA:
  <h3>[judul singkat berita]</h3>
  <p>2-3 kalimat ringkasan. Dilaporkan [Nama Media], ...</p>
  <p><a href="[URL]" target="_blank" rel="noopener">Baca selengkapnya di [Nama Media] →</a></p>
- PENUTUP: 1 paragraf penutup singkat.

OUTPUT JSON (tanpa backtick):
{"headline":"[Topik A], [Topik B]: Rangkuman Berita {{REGION}} {{DATE}}","subheadline":"Deskripsi singkat isi","body_html":"HTML lengkap","tags":["kata-kunci-utama","rangkuman","berita-{{REGION}}"],"focus_keyword":"topik utama rangkuman","seo_description":"Maks 160 karakter"}
PROMPT;
    }

    /* ══════════════════════════════════════════════════════════
       ROUTING KE PROVIDER AI
    ══════════════════════════════════════════════════════════ */
    private static function call(string $system, string $user, int $max_tokens): ?array {
        $provider = get_option('zonauto_ai_provider', 'anthropic');
        $raw = match ($provider) {
            'openai' => self::call_openai($system, $user, $max_tokens),
            'gemini' => self::call_gemini($system, $user, $max_tokens),
            default  => self::call_anthropic($system, $user, $max_tokens),
        };
        return $raw ? self::parse_json($raw) : null;
    }

    /* ── Anthropic ──────────────────────────────────────────── */
    private static function call_anthropic(string $system, string $user, int $max_tokens): ?string {
        $key   = get_option('zonauto_anthropic_key_v3', '') ?: get_option('zonauto_anthropic_key', '');
        $model = get_option('zonauto_anthropic_model', 'claude-sonnet-4-5');
        if (empty($key)) { error_log('[ZonAuto] Anthropic key kosong.'); return null; }

        $resp = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 90,
            'headers' => [
                'Content-Type'      => 'application/json',
                'x-api-key'         => $key,
                'anthropic-version' => '2023-06-01',
            ],
            'body' => wp_json_encode([
                'model'      => $model,
                'max_tokens' => $max_tokens,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $user]],
            ]),
        ]);

        if (is_wp_error($resp)) { error_log('[ZonAuto] Anthropic error: ' . $resp->get_error_message()); return null; }
        $code = wp_remote_retrieve_response_code($resp);
        $body = wp_remote_retrieve_body($resp);
        $data = json_decode($body, true);
        if ($code !== 200 || empty($data['content'][0]['text'])) {
            error_log("[ZonAuto] Anthropic HTTP {$code}: " . substr($body, 0, 400));
            return null;
        }
        return $data['content'][0]['text'];
    }

    /* ── OpenAI ─────────────────────────────────────────────── */
    private static function call_openai(string $system, string $user, int $max_tokens): ?string {
        $key   = get_option('zonauto_openai_key', '');
        $model = get_option('zonauto_openai_model', 'gpt-4o');
        if (empty($key)) { error_log('[ZonAuto] OpenAI key kosong.'); return null; }

        $resp = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'timeout' => 90,
            'headers' => ['Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $key],
            'body'    => wp_json_encode([
                'model'      => $model,
                'max_tokens' => $max_tokens,
                'messages'   => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user',   'content' => $user],
                ],
                'response_format' => ['type' => 'json_object'],
            ]),
        ]);

        if (is_wp_error($resp)) { error_log('[ZonAuto] OpenAI error: ' . $resp->get_error_message()); return null; }
        $code = wp_remote_retrieve_response_code($resp);
        $body = wp_remote_retrieve_body($resp);
        $data = json_decode($body, true);
        if ($code !== 200 || empty($data['choices'][0]['message']['content'])) {
            error_log("[ZonAuto] OpenAI HTTP {$code}: " . substr($body, 0, 400));
            return null;
        }
        return $data['choices'][0]['message']['content'];
    }

    /* ── Gemini ─────────────────────────────────────────────── */
    private static function call_gemini(string $system, string $user, int $max_tokens): ?string {
        $key   = get_option('zonauto_gemini_key', '');
        $model = get_option('zonauto_gemini_model', 'gemini-1.5-pro');
        if (empty($key)) { error_log('[ZonAuto] Gemini key kosong.'); return null; }

        $url  = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}";
        $resp = wp_remote_post($url, [
            'timeout' => 90,
            'headers' => ['Content-Type' => 'application/json'],
            'body'    => wp_json_encode([
                'system_instruction' => ['parts' => [['text' => $system]]],
                'contents'           => [['parts' => [['text' => $user]]]],
                'generationConfig'   => [
                    'maxOutputTokens' => $max_tokens,
                    'responseMimeType' => 'application/json',
                ],
            ]),
        ]);

        if (is_wp_error($resp)) { error_log('[ZonAuto] Gemini error: ' . $resp->get_error_message()); return null; }
        $code = wp_remote_retrieve_response_code($resp);
        $body = wp_remote_retrieve_body($resp);
        $data = json_decode($body, true);
        if ($code !== 200 || empty($data['candidates'][0]['content']['parts'][0]['text'])) {
            error_log("[ZonAuto] Gemini HTTP {$code}: " . substr($body, 0, 400));
            return null;
        }
        return $data['candidates'][0]['content']['parts'][0]['text'];
    }

    /* ── Parse JSON dari response AI ────────────────────────── */
    private static function parse_json(string $raw): ?array {
        $raw = trim($raw);
        $raw = preg_replace('/^```(?:json)?\s*/m', '', $raw);
        $raw = preg_replace('/\s*```$/m', '', $raw);
        $raw = trim($raw);
        $pos = strpos($raw, '{');
        if ($pos !== false && $pos > 0) $raw = substr($raw, $pos);

        $parsed = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('[ZonAuto] JSON parse error: ' . json_last_error_msg() . ' | raw: ' . substr($raw, 0, 300));
            return null;
        }
        return $parsed;
    }
    /* ══════════════════════════════════════════════════════════
       POST-PROCESSING — paksa format byline & baris sumber
       Jaminan bahwa format selalu benar terlepas dari output AI
    ══════════════════════════════════════════════════════════ */

    /**
     * Pastikan byline di paragraf pertama selalu dalam format <strong>BYLINE –</strong>
     * Handles berbagai output AI: plain text, bold sebagian, atau tanpa tag sama sekali.
     */
    private static function fix_byline(string $html, string $byline): string {
        if (empty($html) || empty($byline)) return $html;

        $byline_escaped = preg_quote($byline, '/');

        // Pola yang mungkin dihasilkan AI (dengan atau tanpa tag, dengan atau tanpa tanda –/-):
        $patterns = [
            // Sudah ada <strong> tapi mungkin tanpa – atau formatnya beda
            '/<p>\s*<strong>\s*' . $byline_escaped . '\s*[–\-]?\s*<\/strong>\s*/',
            // Plain text di awal <p> tanpa tag
            '/<p>\s*' . $byline_escaped . '\s*[–\-]\s*/',
            '/<p>\s*\*\*' . $byline_escaped . '\*\*\s*[–\-]?\s*/',
        ];

        $replacement = '<p><strong>' . htmlspecialchars($byline) . ' –</strong> ';

        foreach ($patterns as $pattern) {
            $new = preg_replace($pattern, $replacement, $html, 1);
            if ($new !== null && $new !== $html) {
                return $new;
            }
        }

        // Jika tidak ada byline sama sekali di awal, sisipkan
        if (stripos($html, $byline) === false) {
            $html = preg_replace(
                '/<p>/',
                '<p><strong>' . htmlspecialchars($byline) . ' –</strong> ',
                $html,
                1
            );
        }

        return $html;
    }

    /**
     * Pastikan baris sumber di akhir artikel selalu format:
     * <p class="zonauto-source"><em>Diolah dari laporan <a href="[URL]">[Media]</a>.</em></p>
     *
     * Mengganti berbagai variasi yang mungkin dihasilkan AI:
     * - "Diolah dari laporan ANTARA. Baca sumber asli: ANTARA."
     * - "Diolah dari laporan ANTARA."
     * - Tanpa link, plain text, dsb.
     */
    private static function fix_source_line(string $html, string $source_name, string $source_url): string {
        if (empty($html) || empty($source_name)) return $html;

        $source_esc = preg_quote($source_name, '/');
        $url_clean  = esc_url($source_url);

        // Format target yang benar
        $correct = '<p class="zonauto-source"><em>Diolah dari laporan '
                 . '<a href="' . $url_clean . '" target="_blank" rel="noopener">'
                 . htmlspecialchars($source_name)
                 . '</a>.</em></p>';

        // Hapus semua variasi baris sumber yang ada (dengan atau tanpa link, italic, dll)
        $remove_patterns = [
            // Variasi dengan "Baca sumber asli"
            '/<p[^>]*>\s*<em>[^<]*[Dd]iolah dari[^<]*' . $source_esc . '[^<]*<\/em>\s*<\/p>/s',
            '/<p[^>]*>[^<]*[Dd]iolah dari[^<]*' . $source_esc . '[^<]*<\/p>/s',
            // Variasi dengan link sudah ada tapi formatnya salah
            '/<p[^>]*>\s*<em>[^<]*[Dd]iolah[^<]*<a[^>]*>[^<]*<\/a>[^<]*<\/em>\s*<\/p>/s',
            '/<p[^>]*>\s*<em>[^<]*[Dd]iolah[^<]*<\/em>\s*<\/p>/s',
        ];

        foreach ($remove_patterns as $pattern) {
            $html = preg_replace($pattern, '', $html);
        }

        // Tambahkan baris sumber yang benar di akhir
        $html = rtrim($html) . "
" . $correct;

        return $html;
    }


}
