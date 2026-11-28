<?php
/**
 * Plugin Name:  ZonAuto News
 * Plugin URI:   https://zonautara.com
 * Description:  Scraping berita otomatis via RSS → rewrite AI (Claude/OpenAI/Gemini) → auto-post WordPress & Facebook. Rangkuman multi-berita per region dan Direct Syndication RSS tanpa AI.
 * Version:      3.4.0-rc.3
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Author:       ZonAuTara.com
 * Author URI:   https://zonautara.com
 * License:      GPL-2.0+
 * Text Domain:  zonauto-news
 */

defined('ABSPATH') || exit;

define('ZONAUTO_VERSION',    '3.4.0-rc.3');
define('ZONAUTO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ZONAUTO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ZONAUTO_DB_VERSION', '1.0');

/* ─── Autoload ──────────────────────────────────────────────────── */
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-database.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-rss-fetcher.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-content-extractor.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-ai-rewriter.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-poster-generator.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-image-generator.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-wp-publisher.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-facebook-publisher.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-scheduler.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-default-sources.php';
require_once ZONAUTO_PLUGIN_DIR . 'admin/class-admin.php';
require_once ZONAUTO_PLUGIN_DIR . 'includes/class-syndication.php';

/* ─── Aktivasi & Deaktivasi ─────────────────────────────────────── */
register_activation_hook(__FILE__, ['ZonAuto_Database', 'install']);
register_deactivation_hook(__FILE__, ['ZonAuto_Scheduler', 'deactivate']);
register_deactivation_hook(__FILE__, ['ZonAuto_Syndication', 'deactivate']);

/* ─── Boot — pola IDENTIK v1.1 ──────────────────────────────────── */
add_action('plugins_loaded', function () {
    ZonAuto_Admin::init();
    ZonAuto_Scheduler::init();
    ZonAuto_Syndication::init();
    add_filter('wp_robots', ['ZonAuto_Syndication', 'robots']);
});
