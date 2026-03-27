<?php
defined('ABSPATH') || exit;

class ZonAuto_RSS_Fetcher {

    private static int $timeout = 15;

    /**
     * Fetch entri terbaru dari satu sumber RSS.
     */
    public static function fetch(array $source, int $limit = 5): array {
        $response = wp_remote_get($source['rss_url'], [
            'timeout'    => self::$timeout,
            'user-agent' => 'ZonAutoNews/1.0 (+https://zonautara.com)',
            'sslverify'  => false,
        ]);

        if (is_wp_error($response)) {
            error_log("[ZonAuto] RSS error [{$source['name']}]: " . $response->get_error_message());
            return [];
        }

        $body = wp_remote_retrieve_body($response);
        if (empty($body)) return [];

        // Suppress XML warnings
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
        libxml_clear_errors();

        if (!$xml) {
            // Try Atom
            $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NOERROR);
        }
        if (!$xml) return [];

        $entries = [];

        // RSS 2.0
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                if (count($entries) >= $limit) break;
                $entries[] = self::parse_rss_item($item, $source);
            }
        }
        // Atom
        elseif (isset($xml->entry)) {
            foreach ($xml->entry as $item) {
                if (count($entries) >= $limit) break;
                $entries[] = self::parse_atom_entry($item, $source);
            }
        }

        return array_filter($entries, fn($e) => !empty($e['url']) && !empty($e['title']));
    }

    private static function parse_rss_item($item, array $source): array {
        $namespaces = $item->getNamespaces(true);
        $media = isset($namespaces['media']) ? $item->children($namespaces['media']) : null;
        $content = isset($namespaces['content']) ? $item->children($namespaces['content']) : null;

        $image_url = '';
        if ($media && isset($media->content)) {
            $attrs = $media->content->attributes();
            $image_url = (string)($attrs['url'] ?? '');
        }

        $excerpt = '';
        if ($content && isset($content->encoded)) {
            $excerpt = wp_strip_all_tags((string)$content->encoded);
        } elseif (isset($item->description)) {
            $excerpt = wp_strip_all_tags((string)$item->description);
        }

        return [
            'title'       => trim((string)$item->title),
            'url'         => trim((string)$item->link),
            'excerpt'     => substr($excerpt, 0, 800),
            'published'   => (string)($item->pubDate ?? ''),
            'image_url'   => $image_url,
            'source_name' => $source['name'],
            'source_lang' => $source['lang'],
            'region'      => $source['region'],
        ];
    }

    private static function parse_atom_entry($item, array $source): array {
        $links = $item->link;
        $url = '';
        if ($links) {
            foreach ($links as $link) {
                $rel = (string)($link['rel'] ?? 'alternate');
                if ($rel === 'alternate') { $url = (string)$link['href']; break; }
            }
            if (!$url) $url = (string)$links[0]['href'];
        }

        $excerpt = wp_strip_all_tags((string)($item->summary ?? $item->content ?? ''));

        return [
            'title'       => trim((string)$item->title),
            'url'         => trim($url),
            'excerpt'     => substr($excerpt, 0, 800),
            'published'   => (string)($item->published ?? $item->updated ?? ''),
            'image_url'   => '',
            'source_name' => $source['name'],
            'source_lang' => $source['lang'],
            'region'      => $source['region'],
        ];
    }
}


class ZonAuto_Content_Extractor {

    private static int $timeout = 15;
    private static int $min_length = 300;

    /**
     * Ambil konten penuh artikel dari URL + cari gambar utama.
     * Return: ['body' => string, 'image_url' => string]
     */
    public static function extract(string $url): array {
        $response = wp_remote_get($url, [
            'timeout'    => self::$timeout,
            'user-agent' => 'Mozilla/5.0 (compatible; ZonAutoNews/1.0)',
            'sslverify'  => false,
        ]);

        if (is_wp_error($response)) return ['body' => '', 'image_url' => ''];

        $html = wp_remote_retrieve_body($response);
        if (empty($html)) return ['body' => '', 'image_url' => ''];

        // ── Open Graph image ────────────────────────────────────
        $image_url = '';
        if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/', $html, $m)) {
            $image_url = $m[1];
        } elseif (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/', $html, $m)) {
            $image_url = $m[1];
        }

        // ── Ekstrak teks (sederhana, tanpa DOMDocument agar ringan) ──
        // Hapus script, style, nav, footer
        $html = preg_replace('/<(script|style|nav|footer|header|aside|form|iframe)[^>]*>.*?<\/\1>/si', '', $html);

        // Cari container utama artikel
        $body = '';
        $patterns = [
            '/<article[^>]*>(.*?)<\/article>/si',
            '/class=["\'][^"\']*(?:article|post|entry|content|body)-?(?:body|content|text|detail)[^"\']*["\'][^>]*>(.*?)<\/(?:div|section|article)>/si',
            '/itemprop=["\']articleBody["\'][^>]*>(.*?)<\/(?:div|section|article)>/si',
        ];
        foreach ($patterns as $pat) {
            if (preg_match($pat, $html, $m)) {
                $body = wp_strip_all_tags($m[1]);
                $body = self::clean($body);
                if (strlen($body) >= self::$min_length) break;
            }
        }

        // Fallback: kumpulkan semua <p>
        if (strlen($body) < self::$min_length) {
            preg_match_all('/<p[^>]*>(.*?)<\/p>/si', $html, $m);
            $body = wp_strip_all_tags(implode("\n", $m[1] ?? []));
            $body = self::clean($body);
        }

        return [
            'body'      => substr($body, 0, 6000),
            'image_url' => $image_url,
        ];
    }

    private static function clean(string $text): string {
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/https?:\/\/\S+/', '', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = preg_replace('/[ \t]{2,}/', ' ', $text);
        return trim($text);
    }
}
