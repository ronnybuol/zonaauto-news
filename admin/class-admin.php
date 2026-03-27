<?php
defined('ABSPATH') || exit;

class ZonAuto_Admin {

    public static function init(): void {
        add_action('admin_menu',             [__CLASS__, 'register_menu']);
        add_action('admin_enqueue_scripts',  [__CLASS__, 'enqueue_assets']);
        add_action('admin_post_zonauto_save_settings', [__CLASS__, 'save_settings']);
        add_action('admin_post_zonauto_save_source',   [__CLASS__, 'save_source']);
        add_action('admin_post_zonauto_delete_source', [__CLASS__, 'delete_source']);
        add_action('admin_post_zonauto_toggle_source', [__CLASS__, 'toggle_source']);
        add_action('wp_ajax_zonauto_run_now',          [__CLASS__, 'ajax_run_now']);
        add_action('wp_ajax_zonauto_verify_fb',        [__CLASS__, 'ajax_verify_fb']);
        add_action('wp_ajax_zonauto_test_rss',         [__CLASS__, 'ajax_test_rss']);
    }

    /* ─── Menu ──────────────────────────────────────────────────── */
    public static function register_menu(): void {
        add_menu_page(
            'ZonAuto News',
            'ZonAuto News',
            'manage_options',
            'zonauto-news',
            [__CLASS__, 'page_dashboard'],
            'dashicons-rss',
            30
        );
        add_submenu_page('zonauto-news', 'Dashboard',     'Dashboard',     'manage_options', 'zonauto-news',         [__CLASS__, 'page_dashboard']);
        add_submenu_page('zonauto-news', 'Sumber Berita', 'Sumber Berita', 'manage_options', 'zonauto-sources',      [__CLASS__, 'page_sources']);
        add_submenu_page('zonauto-news', 'Pengaturan',    'Pengaturan',    'manage_options', 'zonauto-settings',     [__CLASS__, 'page_settings']);
        add_submenu_page('zonauto-news', 'Log Artikel',   'Log Artikel',   'manage_options', 'zonauto-log',          [__CLASS__, 'page_log']);
    }

    /* ─── Assets ────────────────────────────────────────────────── */
    public static function enqueue_assets(string $hook): void {
        if (strpos($hook, 'zonauto') === false) return;
        wp_enqueue_style('zonauto-admin', ZONAUTO_PLUGIN_URL . 'admin/css/admin.css', [], ZONAUTO_VERSION);
        wp_enqueue_script('zonauto-admin', ZONAUTO_PLUGIN_URL . 'admin/js/admin.js', ['jquery'], ZONAUTO_VERSION, true);
        wp_localize_script('zonauto-admin', 'ZonAuto', [
            'nonce'   => wp_create_nonce('zonauto_ajax'),
            'ajaxurl' => admin_url('admin-ajax.php'),
        ]);
    }

    /* ─── Page: Dashboard ───────────────────────────────────────── */
    public static function page_dashboard(): void {
        $stats   = ZonAuto_Database::get_stats();
        $runs    = ZonAuto_Database::get_recent_runs(5);
        $next_rw = wp_next_scheduled(ZonAuto_Scheduler::HOOK_REWRITE);
        $next_sm = wp_next_scheduled(ZonAuto_Scheduler::HOOK_SUMMARY);
        include ZONAUTO_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    /* ─── Page: Sumber Berita ───────────────────────────────────── */
    public static function page_sources(): void {
        $sources    = ZonAuto_Database::get_sources(false);
        $categories = get_categories(['hide_empty' => false]);
        // Form tambah/edit sumber
        $editing = null;
        if (!empty($_GET['edit'])) {
            global $wpdb;
            $editing = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}zonauto_sources WHERE id = %d", (int)$_GET['edit']
            ), ARRAY_A);
        }
        include ZONAUTO_PLUGIN_DIR . 'admin/views/sources.php';
    }

    /* ─── Page: Pengaturan ──────────────────────────────────────── */
    public static function page_settings(): void {
        $categories = get_categories(['hide_empty' => false]);
        $authors    = get_users(['role__in' => ['administrator', 'editor', 'author']]);
        $models     = ZonAuto_AI_Rewriter::get_models();
        include ZONAUTO_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /* ─── Page: Log ─────────────────────────────────────────────── */
    public static function page_log(): void {
        $articles = ZonAuto_Database::get_recent_articles(100);
        include ZONAUTO_PLUGIN_DIR . 'admin/views/log.php';
    }

    /* ─── POST: Simpan pengaturan ───────────────────────────────── */
    public static function save_settings(): void {
        check_admin_referer('zonauto_save_settings');
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        $fields = [
            'zonauto_anthropic_key'            => 'sanitize_text_field',
            'zonauto_fb_token'                 => 'sanitize_text_field',
            'zonauto_fb_page_id'               => 'sanitize_text_field',
            'zonauto_post_status'              => 'sanitize_text_field',
            'zonauto_post_author'              => 'intval',
            'zonauto_default_category'         => 'intval',
            'zonauto_interval'                 => 'intval',
            'zonauto_summary_interval'         => 'intval',
            'zonauto_summary_count'            => 'intval',
            'zonauto_summary_category_nasional'=> 'intval',
            'zonauto_summary_category_sulut'   => 'intval',
            'zonauto_max_per_source'           => 'intval',
            'zonauto_byline'                   => 'sanitize_text_field',
            'zonauto_disclaimer'               => 'sanitize_textarea_field',
            'zonauto_disclaimer_bg'            => 'sanitize_hex_color',
            'zonauto_disclaimer_border'        => 'sanitize_hex_color',
        ];

        // Fields baru v3
        $new_fields = [
            'zonauto_ai_provider'     => 'sanitize_text_field',
            'zonauto_anthropic_key_v3'=> 'sanitize_text_field',
            'zonauto_anthropic_model' => 'sanitize_text_field',
            'zonauto_openai_key'      => 'sanitize_text_field',
            'zonauto_openai_model'    => 'sanitize_text_field',
            'zonauto_gemini_key'      => 'sanitize_text_field',
            'zonauto_gemini_model'    => 'sanitize_text_field',
            'zonauto_publish_target'  => 'sanitize_text_field',
            'zonauto_rw_sched_type'   => 'sanitize_text_field',
            'zonauto_sm_sched_type'   => 'sanitize_text_field',
            'zonauto_image_label'     => 'sanitize_text_field',
            'zonauto_image_label_color'=> 'sanitize_hex_color',
        ];
        $new_int_fields = ['zonauto_rw_interval_hours','zonauto_rw_times_per_day','zonauto_rw_every_x_days','zonauto_sm_interval_hours','zonauto_sm_times_per_day','zonauto_sm_every_x_days','zonauto_summary_interval'];
        foreach ($new_fields as $key => $sanitizer) {
            if (isset($_POST[$key])) update_option($key, $sanitizer($_POST[$key]));
        }
        foreach ($new_int_fields as $key) {
            if (isset($_POST[$key])) update_option($key, (int)$_POST[$key]);
        }

        foreach ($fields as $key => $sanitizer) {
            if (isset($_POST[$key])) {
                update_option($key, $sanitizer($_POST[$key]));
            }
        }
        update_option('zonauto_post_to_fb',                isset($_POST['zonauto_post_to_fb'])                ? 1 : 0);
        update_option('zonauto_summary_enabled',  isset($_POST['zonauto_summary_enabled'])  ? 1 : 0);
        if (isset($_POST['zonauto_prompt_rewrite'])) update_option('zonauto_prompt_rewrite', sanitize_textarea_field($_POST['zonauto_prompt_rewrite']));
        if (isset($_POST['zonauto_prompt_summary'])) update_option('zonauto_prompt_summary', sanitize_textarea_field($_POST['zonauto_prompt_summary']));
        update_option('zonauto_summary_region_nasional', isset($_POST['zonauto_summary_region_nasional']) ? 1 : 0);
        update_option('zonauto_summary_region_sulut',    isset($_POST['zonauto_summary_region_sulut'])    ? 1 : 0);

        // Reschedule cron jika interval berubah
        ZonAuto_Scheduler::reschedule();

        wp_redirect(add_query_arg(['page' => 'zonauto-settings', 'saved' => 1], admin_url('admin.php')));
        exit;
    }

    /* ─── POST: Simpan sumber berita ────────────────────────────── */
    public static function save_source(): void {
        check_admin_referer('zonauto_save_source');
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        $data = [
            'name'        => sanitize_text_field($_POST['name'] ?? ''),
            'rss_url'     => esc_url_raw($_POST['rss_url'] ?? ''),
            'site_url'    => esc_url_raw($_POST['site_url'] ?? ''),
            'region'      => sanitize_text_field($_POST['region'] ?? 'nasional'),
            'lang'        => sanitize_text_field($_POST['lang'] ?? 'id'),
            'credibility' => sanitize_text_field($_POST['credibility'] ?? 'sedang'),
            'wp_category' => (int)($_POST['wp_category'] ?? 0),
            'is_active'   => 1,
        ];
        if (!empty($_POST['source_id'])) $data['id'] = (int)$_POST['source_id'];

        ZonAuto_Database::upsert_source($data);
        wp_redirect(add_query_arg(['page' => 'zonauto-sources', 'saved' => 1], admin_url('admin.php')));
        exit;
    }

    public static function delete_source(): void {
        check_admin_referer('zonauto_delete_source');
        if (!current_user_can('manage_options')) wp_die('Unauthorized');
        ZonAuto_Database::delete_source((int)$_POST['source_id']);
        wp_redirect(add_query_arg(['page' => 'zonauto-sources', 'deleted' => 1], admin_url('admin.php')));
        exit;
    }

    public static function toggle_source(): void {
        check_admin_referer('zonauto_toggle_source');
        if (!current_user_can('manage_options')) wp_die('Unauthorized');
        ZonAuto_Database::toggle_source((int)$_POST['source_id'], (int)$_POST['active']);
        wp_redirect(add_query_arg(['page' => 'zonauto-sources'], admin_url('admin.php')));
        exit;
    }

    /* ─── AJAX: Run Now ─────────────────────────────────────────── */
    public static function ajax_run_now(): void {
        check_ajax_referer('zonauto_ajax', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        $mode      = sanitize_text_field($_POST['mode'] ?? 'rewrite');
        $test_mode = !empty($_POST['test_mode']) && intval($_POST['test_mode']) === 1;
        set_time_limit(300);

        if ($mode === 'summary') {
            $run_stats = ZonAuto_Scheduler::run_summary($test_mode);
        } else {
            $run_stats = ZonAuto_Scheduler::run_rewrite($test_mode);
        }

        $label = $test_mode ? ' [Uji Coba]' : '';
        wp_send_json_success([
            'stats'   => $run_stats,
            'message' => 'Run ' . strtoupper($mode) . $label . ' selesai.',
        ]);
    }

    /* ─── AJAX: Verify Facebook token ──────────────────────────── */
    public static function ajax_verify_fb(): void {
        check_ajax_referer('zonauto_ajax', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');
        $result = ZonAuto_Facebook_Publisher::verify_token();
        wp_send_json($result);
    }

    /* ─── AJAX: Test RSS feed ────────────────────────────────────── */
    public static function ajax_test_rss(): void {
        check_ajax_referer('zonauto_ajax', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');
        $url     = esc_url_raw($_POST['rss_url'] ?? '');
        $entries = ZonAuto_RSS_Fetcher::fetch(['name' => 'Test', 'rss_url' => $url, 'lang' => 'id', 'region' => 'test'], 3);
        if (empty($entries)) {
            wp_send_json_error('Tidak ada entri ditemukan di RSS ini.');
        }
        wp_send_json_success(['count' => count($entries), 'sample' => $entries[0]['title'] ?? '-']);
    }
}
