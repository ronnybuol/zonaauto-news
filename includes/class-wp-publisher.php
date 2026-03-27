<?php
defined('ABSPATH') || exit;

/**
 * ZonAuto_WP_Publisher v3.3.1
 * - Featured image: ambil langsung dari sumber (tidak ada frame/editing)
 * - Caption foto: menyertakan nama media sumber
 * - Focus keyword: ambil dari field focus_keyword (bukan tags[0])
 * - Tags: max 3
 */
class ZonAuto_WP_Publisher {

    public static function publish(array $rewritten, array $article, string $mode = 'rewrite'): int {
        if (get_option('zonauto_publish_target', 'both') === 'facebook') return 0;

        $body_html = self::append_disclaimer($rewritten['body_html'] ?? '');
        $cat_id    = self::resolve_category($article);

        // Focus keyword: prioritas dari field focus_keyword, fallback ke tags[0]
        $focus_kw = trim($rewritten['focus_keyword'] ?? $rewritten['tags'][0] ?? '');

        // Tags: maksimal 3
        $tags = array_slice((array)($rewritten['tags'] ?? []), 0, 3);

        $post_id = wp_insert_post([
            'post_title'    => sanitize_text_field($rewritten['headline']        ?? 'Berita Terkini'),
            'post_content'  => wp_kses_post($body_html),
            'post_excerpt'  => sanitize_text_field($rewritten['seo_description'] ?? ''),
            'post_status'   => get_option('zonauto_post_status', 'draft'),
            'post_author'   => (int) get_option('zonauto_post_author', 1),
            'post_category' => array_filter([$cat_id]),
            'meta_input'    => [
                '_zonauto_mode'               => $mode,
                '_zonauto_source_name'        => $article['source_name'] ?? '',
                '_zonauto_source_url'         => $article['url']         ?? '',
                '_zonauto_subheadline'        => $rewritten['subheadline'] ?? '',
                // Yoast SEO
                '_yoast_wpseo_metadesc'       => $rewritten['seo_description'] ?? '',
                '_yoast_wpseo_focuskw'        => $focus_kw,
                // Rank Math SEO
                'rank_math_description'       => $rewritten['seo_description'] ?? '',
                'rank_math_focus_keyword'     => $focus_kw,
            ],
        ], true);

        if (is_wp_error($post_id)) {
            error_log('[ZonAuto] wp_insert_post error: ' . $post_id->get_error_message());
            return 0;
        }

        // Tags (max 3)
        if (!empty($tags)) {
            wp_set_post_tags($post_id, $tags, false);
        }

        // Featured image: ambil langsung dari URL sumber (tanpa poster generator)
        // Caption: menyertakan nama media sumber
        if (!empty($article['image_url'])) {
            $caption = 'Foto: ' . ($article['source_name'] ?? '');
            self::set_featured_image($post_id, $article['image_url'], $rewritten['headline'], $caption);
        }

        return $post_id;
    }

    /* ─── Disclaimer di akhir konten ─────────────────────────── */
    private static function append_disclaimer(string $html): string {
        $text   = get_option('zonauto_disclaimer',
            'Disclaimer: Konten ini dihasilkan secara otomatis dengan pengerjaan sebagian melibatkan bantuan AI. Mohon untuk memverifikasi kembali data dan informasi yang tercantum.');
        $bg     = esc_attr(get_option('zonauto_disclaimer_bg',     '#FFF8E1'));
        $border = esc_attr(get_option('zonauto_disclaimer_border', '#F9A825'));

        $box = sprintf(
            '<div class="zonauto-disclaimer" style="background:%s;border-left:5px solid %s;'
            . 'padding:14px 18px;margin:32px 0 16px;border-radius:4px;font-size:0.87em;color:#555;line-height:1.6;">'
            . '<strong>⚠️ Disclaimer:</strong> %s</div>',
            $bg, $border, esc_html($text)
        );

        return $html . "\n\n" . $box;
    }

    /* ─── Resolve kategori ────────────────────────────────────── */
    private static function resolve_category(array $article): int {
        if (!empty($article['wp_category'])) return (int) $article['wp_category'];
        return (int) get_option('zonauto_default_category', 0);
    }

    /* ─── Download & attach featured image dari URL dengan caption ─ */
    private static function set_featured_image(int $post_id, string $url, string $title, string $caption = ''): void {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        if (!filter_var($url, FILTER_VALIDATE_URL)) return;

        $tmp = download_url($url, 20);
        if (is_wp_error($tmp)) {
            error_log('[ZonAuto] download_url error: ' . $tmp->get_error_message());
            return;
        }

        $mime = mime_content_type($tmp);
        if (!$mime || !str_starts_with($mime, 'image/')) {
            @unlink($tmp);
            return;
        }

        $ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $ext     = $ext_map[$mime] ?? 'jpg';

        $file = [
            'name'     => sanitize_file_name(substr($title, 0, 50)) . '.' . $ext,
            'type'     => $mime,
            'tmp_name' => $tmp,
            'error'    => 0,
            'size'     => filesize($tmp),
        ];

        // Sideload dengan caption
        $att_id = media_handle_sideload($file, $post_id, $caption);
        @unlink($tmp);

        if (is_wp_error($att_id)) {
            error_log('[ZonAuto] media_handle_sideload error: ' . $att_id->get_error_message());
            return;
        }

        // Update caption di attachment
        if (!empty($caption)) {
            wp_update_post([
                'ID'           => $att_id,
                'post_excerpt' => sanitize_text_field($caption), // caption di WP disimpan di post_excerpt
            ]);
        }

        set_post_thumbnail($post_id, $att_id);
    }

    /* ─── Format teks Facebook ─────────────────────────────────── */
    public static function format_fb_text(array $rewritten, string $source_name, string $source_url, string $wp_url): string {
        $headline    = $rewritten['headline']    ?? '';
        $subheadline = $rewritten['subheadline'] ?? '';
        $tags        = array_slice((array)($rewritten['tags'] ?? []), 0, 3);

        $excerpt  = wp_strip_all_tags($rewritten['body_html'] ?? '');
        $excerpt  = substr(preg_replace('/\s+/', ' ', $excerpt), 0, 400) . '...';

        $tags_str = implode(' ', array_map(
            fn($t) => '#' . preg_replace('/[\s\-]+/', '', $t),
            $tags
        ));

        $sumber_line = $source_url
            ? "📌 Sumber: {$source_name}\n🔗 Baca di ZonAuTara: {$wp_url}"
            : "🔗 Baca selengkapnya: {$wp_url}";

        return "📰 {$headline}\n\n{$subheadline}\n\n{$excerpt}\n\n"
             . "━━━━━━━━━━━━━━━━━━━━\n"
             . "{$sumber_line}\n\n"
             . $tags_str;
    }
}
