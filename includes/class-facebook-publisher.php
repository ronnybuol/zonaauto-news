<?php
defined('ABSPATH') || exit;

class ZonAuto_Facebook_Publisher {

    private static string $api_version = 'v19.0';

    private static function base_url(): string {
        return 'https://graph.facebook.com/' . self::$api_version;
    }

    /**
     * Post ke Facebook Page.
     * Jika ada thumbnail WP post → upload sebagai foto.
     * Return: FB post ID atau '' jika gagal/dinonaktifkan.
     */
    public static function publish(string $message, int $wp_post_id = 0): string {
        if (get_option('zonauto_publish_target','both') === 'wordpress') return '';
        if (!get_option('zonauto_post_to_fb', 0) && get_option('zonauto_publish_target','both') === 'both') return '';

        $token   = get_option('zonauto_fb_token', '');
        $page_id = get_option('zonauto_fb_page_id', '');
        if (empty($token) || empty($page_id)) {
            error_log('[ZonAuto] Facebook token atau Page ID kosong.');
            return '';
        }

        // Coba post dengan foto (thumbnail)
        $thumb_url = '';
        if ($wp_post_id) {
            $thumb_id  = get_post_thumbnail_id($wp_post_id);
            $thumb_url = $thumb_id ? wp_get_attachment_url($thumb_id) : '';
        }

        if ($thumb_url) {
            return self::post_with_photo($message, $thumb_url, $token, $page_id);
        }
        return self::post_text_only($message, $token, $page_id);
    }

    private static function post_with_photo(string $caption, string $photo_url, string $token, string $page_id): string {
        $response = wp_remote_post(self::base_url() . "/{$page_id}/photos", [
            'timeout' => 30,
            'body'    => [
                'url'          => $photo_url,
                'caption'      => $caption,
                'access_token' => $token,
                'published'    => 'true',
            ],
        ]);

        if (is_wp_error($response)) {
            error_log('[ZonAuto] FB photo post error: ' . $response->get_error_message());
            return self::post_text_only($caption, $token, $page_id);
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        $code = wp_remote_retrieve_response_code($response);

        if ($code === 200 && !empty($data['post_id'])) {
            return $data['post_id'];
        }
        if ($code === 200 && !empty($data['id'])) {
            return $data['id'];
        }

        error_log('[ZonAuto] FB photo response: ' . wp_remote_retrieve_body($response));
        return self::post_text_only($caption, $token, $page_id);
    }

    private static function post_text_only(string $message, string $token, string $page_id): string {
        $response = wp_remote_post(self::base_url() . "/{$page_id}/feed", [
            'timeout' => 20,
            'body'    => [
                'message'      => $message,
                'access_token' => $token,
            ],
        ]);

        if (is_wp_error($response)) {
            error_log('[ZonAuto] FB text post error: ' . $response->get_error_message());
            return '';
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        return $data['id'] ?? '';
    }

    /**
     * Verifikasi apakah Page Access Token masih valid.
     */
    public static function verify_token(): array {
        $token   = get_option('zonauto_fb_token', '');
        $page_id = get_option('zonauto_fb_page_id', '');

        if (empty($token) || empty($page_id)) {
            return ['ok' => false, 'message' => 'Token atau Page ID kosong.'];
        }

        $response = wp_remote_get(self::base_url() . "/{$page_id}", [
            'timeout' => 10,
            'body'    => ['access_token' => $token, 'fields' => 'name,id'],
        ]);

        if (is_wp_error($response)) {
            return ['ok' => false, 'message' => $response->get_error_message()];
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        $code = wp_remote_retrieve_response_code($response);

        if ($code === 200 && !empty($data['name'])) {
            return ['ok' => true, 'message' => "✅ Token valid. Page: {$data['name']} ({$data['id']})"];
        }

        $err = $data['error']['message'] ?? 'Unknown error';
        return ['ok' => false, 'message' => "❌ {$err}"];
    }
}
