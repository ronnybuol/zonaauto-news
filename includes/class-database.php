<?php
defined('ABSPATH') || exit;

class ZonAuto_Database {

    /* ─── Install saat aktivasi plugin ─────────────────────────── */
    public static function install() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        // Tabel sumber berita (RSS feeds)
        $sql_sources = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}zonauto_sources (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name          VARCHAR(120) NOT NULL,
            rss_url       VARCHAR(500) NOT NULL,
            site_url      VARCHAR(500) DEFAULT '',
            region        VARCHAR(60)  DEFAULT 'nasional',
            lang          VARCHAR(5)   DEFAULT 'id',
            credibility   VARCHAR(20)  DEFAULT 'tinggi',
            is_active     TINYINT(1)   DEFAULT 1,
            wp_category   INT UNSIGNED DEFAULT 0,
            created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY rss_url (rss_url(255))
        ) $charset;";

        // Tabel artikel yang sudah diproses (deduplication)
        $sql_articles = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}zonauto_articles (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            url_hash      VARCHAR(64)  NOT NULL,
            source_url    TEXT         NOT NULL,
            source_name   VARCHAR(120) NOT NULL,
            original_title TEXT,
            mode          VARCHAR(20)  DEFAULT 'rewrite',
            wp_post_id    BIGINT UNSIGNED DEFAULT 0,
            fb_post_id    VARCHAR(60)  DEFAULT '',
            status        VARCHAR(20)  DEFAULT 'pending',
            error_msg     TEXT,
            fetched_at    DATETIME     DEFAULT CURRENT_TIMESTAMP,
            posted_at     DATETIME     DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY url_hash (url_hash),
            KEY status (status),
            KEY fetched_at (fetched_at)
        ) $charset;";

        // Tabel log run
        $sql_runs = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}zonauto_runs (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
            run_at        DATETIME     DEFAULT CURRENT_TIMESTAMP,
            mode          VARCHAR(20)  DEFAULT 'rewrite',
            sources_hit   INT          DEFAULT 0,
            articles_new  INT          DEFAULT 0,
            posted_wp     INT          DEFAULT 0,
            posted_fb     INT          DEFAULT 0,
            errors        INT          DEFAULT 0,
            duration_sec  FLOAT        DEFAULT 0,
            PRIMARY KEY (id)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql_sources);
        dbDelta($sql_articles);
        dbDelta($sql_runs);

        update_option('zonauto_db_version', ZONAUTO_DB_VERSION);

        // Seed sumber default jika tabel baru
        if (!(int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}zonauto_sources")) {
            ZonAuto_Default_Sources::seed();
        }

        // Default options
        $defaults = [
            'zonauto_anthropic_key'      => '',
            'zonauto_fb_token'           => '',
            'zonauto_fb_page_id'         => '',
            'zonauto_post_status'        => 'publish',
            'zonauto_post_author'        => 1,
            'zonauto_default_category'   => 0,
            'zonauto_interval'           => 30,
            'zonauto_mode'               => 'rewrite',
            'zonauto_summary_count'      => 5,
            'zonauto_max_per_source'     => 3,
            'zonauto_post_to_fb'                  => 0,
            'zonauto_summary_interval'            => 120,
            'zonauto_summary_region_nasional'     => 1,
            'zonauto_summary_region_sulut'        => 1,
            'zonauto_summary_category_nasional'   => 0,
            'zonauto_summary_category_sulut'      => 0,
            'zonauto_byline'             => 'ZONAUTARA.com',
            'zonauto_disclaimer'         => 'Disclaimer: Konten ini dihasilkan secara otomatis dengan pengerjaan sebagian melibatkan bantuan AI. Mohon untuk memverifikasi kembali data dan informasi yang tercantum.',
            'zonauto_disclaimer_bg'      => '#FFF8E1',
            'zonauto_disclaimer_border'  => '#F9A825',
            // Fitur v3 baru
            'zonauto_ai_provider'               => 'anthropic',
            'zonauto_anthropic_key_v3'          => '',
            'zonauto_anthropic_model'           => 'claude-sonnet-4-5',
            'zonauto_openai_key'                => '',
            'zonauto_openai_model'              => 'gpt-4o',
            'zonauto_gemini_key'                => '',
            'zonauto_gemini_model'              => 'gemini-1.5-pro',
            'zonauto_publish_target'            => 'both',
            'zonauto_rw_sched_type'             => 'interval_hours',
            'zonauto_rw_interval_hours'         => 2,
            'zonauto_rw_times_per_day'          => 6,
            'zonauto_rw_every_x_days'           => 1,
            'zonauto_sm_sched_type'             => 'interval_hours',
            'zonauto_sm_interval_hours'         => 4,
            'zonauto_sm_times_per_day'          => 4,
            'zonauto_sm_every_x_days'           => 1,
            'zonauto_image_label'               => 'BERITA TERKINI',
            'zonauto_image_label_color'         => '#C0392B',
            'zonauto_summary_enabled'              => 1,
            'zonauto_prompt_rewrite'               => '',
            'zonauto_prompt_summary'               => '',
        ];
        foreach ($defaults as $key => $val) {
            if (get_option($key) === false) add_option($key, $val);
        }
    }

    /* ─── Sumber ──────────────────────────────────────────────── */
    public static function get_sources(bool $active_only = true): array {
        global $wpdb;
        $where = $active_only ? "WHERE is_active = 1" : "";
        return $wpdb->get_results("SELECT * FROM {$wpdb->prefix}zonauto_sources $where ORDER BY region, name", ARRAY_A);
    }

    public static function get_source(int $id): ?array {
        global $wpdb;
        $row = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}zonauto_sources WHERE id = %d", $id),
            ARRAY_A
        );
        return $row ?: null;
    }

    public static function upsert_source(array $data): bool {
        global $wpdb;
        $table = $wpdb->prefix . 'zonauto_sources';
        if (!empty($data['id'])) {
            return (bool) $wpdb->update($table, $data, ['id' => $data['id']]);
        }
        return (bool) $wpdb->insert($table, $data);
    }

    public static function delete_source(int $id): bool {
        global $wpdb;
        return (bool) $wpdb->delete($wpdb->prefix . 'zonauto_sources', ['id' => $id]);
    }

    public static function toggle_source(int $id, int $active): bool {
        global $wpdb;
        return (bool) $wpdb->update($wpdb->prefix . 'zonauto_sources', ['is_active' => $active], ['id' => $id]);
    }

    /* ─── Deduplication ───────────────────────────────────────── */
    public static function is_duplicate(string $url): bool {
        global $wpdb;
        $hash = hash('sha256', $url);
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}zonauto_articles WHERE url_hash = %s", $hash
        ));
    }

    public static function mark_fetched(string $url, string $source, string $title, string $mode = 'rewrite'): void {
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'zonauto_articles', [
            'url_hash'      => hash('sha256', $url),
            'source_url'    => $url,
            'source_name'   => $source,
            'original_title'=> $title,
            'mode'          => $mode,
            'status'        => 'fetched',
        ]);
    }

    public static function mark_posted(string $url, int $wp_post_id, string $fb_post_id = ''): void {
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'zonauto_articles',
            ['status' => 'posted', 'wp_post_id' => $wp_post_id, 'fb_post_id' => $fb_post_id, 'posted_at' => current_time('mysql')],
            ['url_hash' => hash('sha256', $url)]
        );
    }

    public static function mark_error(string $url, string $msg): void {
        global $wpdb;
        $wpdb->update(
            $wpdb->prefix . 'zonauto_articles',
            ['status' => 'error', 'error_msg' => $msg],
            ['url_hash' => hash('sha256', $url)]
        );
    }

    /* ─── Log & history ───────────────────────────────────────── */
    public static function log_run(array $data): void {
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'zonauto_runs', $data);
    }

    public static function get_recent_articles(int $limit = 50): array {
        global $wpdb;
        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}zonauto_articles ORDER BY fetched_at DESC LIMIT %d", $limit),
            ARRAY_A
        );
    }

    public static function get_recent_runs(int $limit = 20): array {
        global $wpdb;
        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}zonauto_runs ORDER BY run_at DESC LIMIT %d", $limit),
            ARRAY_A
        );
    }

    public static function get_stats(): array {
        global $wpdb;
        $p = $wpdb->prefix . 'zonauto_articles';
        return [
            'total'   => (int) $wpdb->get_var("SELECT COUNT(*) FROM $p"),
            'posted'  => (int) $wpdb->get_var("SELECT COUNT(*) FROM $p WHERE status='posted'"),
            'error'   => (int) $wpdb->get_var("SELECT COUNT(*) FROM $p WHERE status='error'"),
            'today'   => (int) $wpdb->get_var("SELECT COUNT(*) FROM $p WHERE DATE(posted_at)=CURDATE() AND status='posted'"),
        ];
    }
}
