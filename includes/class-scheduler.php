<?php
defined('ABSPATH') || exit;

class ZonAuto_Scheduler {

    const HOOK_REWRITE = 'zonauto_run_rewrite';
    const HOOK_SUMMARY = 'zonauto_run_summary';

    public static function init(): void {
        add_action(self::HOOK_REWRITE, [__CLASS__, 'run_rewrite']);
        add_action(self::HOOK_SUMMARY, [__CLASS__, 'run_summary']);
        add_filter('cron_schedules',   [__CLASS__, 'add_intervals']);
        self::maybe_schedule();
    }

    public static function add_intervals(array $s): array {
        for ($h = 2; $h <= 12; $h++) {
            $s["zonauto_{$h}h"] = ['interval'=>$h*3600,'display'=>"ZonAuto: setiap {$h} jam"];
        }
        foreach ([1,2,3,4,6,8,12] as $n) {
            $s["zonauto_d{$n}"] = ['interval'=>(int)(86400/$n),'display'=>"ZonAuto: {$n}x/hari"];
        }
        for ($d = 1; $d <= 7; $d++) {
            $s["zonauto_x{$d}d"] = ['interval'=>$d*86400,'display'=>"ZonAuto: setiap {$d} hari"];
        }
        // Backward compat dengan v1.1
        $intervals = [10,15,20,30,45,60,90,120,180,240,360,720];
        foreach ($intervals as $m) {
            $s["every_{$m}_minutes"] = ['interval'=>$m*60,'display'=>"Setiap {$m} menit"];
        }
        return $s;
    }

    private static function rw_key(): string {
        $type = get_option('zonauto_rw_sched_type', 'interval_hours');
        return match($type) {
            'times_per_day' => 'zonauto_d'.(int)get_option('zonauto_rw_times_per_day',6),
            'every_x_days'  => 'zonauto_x'.(int)get_option('zonauto_rw_every_x_days',1).'d',
            default         => 'zonauto_'.(int)get_option('zonauto_rw_interval_hours',2).'h',
        };
    }

    private static function sm_key(): string {
        $type = get_option('zonauto_sm_sched_type', 'interval_hours');
        return match($type) {
            'times_per_day' => 'zonauto_d'.(int)get_option('zonauto_sm_times_per_day',4),
            'every_x_days'  => 'zonauto_x'.(int)get_option('zonauto_sm_every_x_days',1).'d',
            default         => 'zonauto_'.(int)get_option('zonauto_sm_interval_hours',4).'h',
        };
    }

    public static function maybe_schedule(): void {
        if (!wp_next_scheduled(self::HOOK_REWRITE)) wp_schedule_event(time()+60,  self::rw_key(), self::HOOK_REWRITE);
        if (!wp_next_scheduled(self::HOOK_SUMMARY)) wp_schedule_event(time()+120, self::sm_key(), self::HOOK_SUMMARY);
    }

    public static function reschedule(): void { self::deactivate(); self::maybe_schedule(); }

    public static function deactivate(): void {
        foreach ([self::HOOK_REWRITE,self::HOOK_SUMMARY] as $h) {
            $ts = wp_next_scheduled($h); if ($ts) wp_unschedule_event($ts,$h);
        }
    }

    /* ═══════════════════════════════════════════════════════
       RUN REWRITE
    ═══════════════════════════════════════════════════════ */
    public static function run_rewrite(bool $test = false): array {
        $t0    = microtime(true);
        $stats = ['mode'=>'rewrite','sources_hit'=>0,'articles_new'=>0,'posted_wp'=>0,'posted_fb'=>0,'errors'=>0];
        $max   = $test ? 1 : (int)get_option('zonauto_max_per_source', 3);
        $target = get_option('zonauto_publish_target', 'both');

        error_log('[ZonAuto] ▶ REWRITE'.($test?' [TEST]':''));

        foreach (ZonAuto_Database::get_sources(true) as $src) {
            if ($test && ($stats['posted_wp']+$stats['posted_fb']) >= 1) break;
            $entries = ZonAuto_RSS_Fetcher::fetch($src, $test ? 6 : $max*2);
            if (empty($entries)) continue;
            $stats['sources_hit']++;
            $n = 0;
            foreach ($entries as $entry) {
                if ($n >= $max) break;
                if (ZonAuto_Database::is_duplicate($entry['url'])) continue;
                $ext = ZonAuto_Content_Extractor::extract($entry['url']);
                $entry['body']      = $ext['body'];
                $entry['image_url'] = $entry['image_url'] ?: $ext['image_url'];
                if (strlen($entry['body']) < 150 && strlen($entry['excerpt']??'') < 80) continue;

                ZonAuto_Database::mark_fetched($entry['url'], $src['name'], $entry['title'], 'rewrite');
                $stats['articles_new']++;

                $rw = ZonAuto_AI_Rewriter::rewrite($entry);
                if (!$rw) { ZonAuto_Database::mark_error($entry['url'],'ai_failed'); $stats['errors']++; continue; }

                $poster = ZonAuto_Image_Generator::create($rw['headline'], $src['name'], $entry['image_url']?:null);
                $entry['poster_path'] = $poster;
                $entry['wp_category'] = (int)($src['wp_category']??0);

                $wp_id = 0;
                if ($target !== 'facebook') {
                    $wp_id = ZonAuto_WP_Publisher::publish($rw, $entry, 'rewrite');
                    if ($wp_id) { $stats['posted_wp']++; error_log("[ZonAuto] ✅ WP#{$wp_id}: {$rw['headline']}"); }
                }

                $fb_id = '';
                if ($target !== 'wordpress') {
                    $fb_text = ZonAuto_WP_Publisher::format_fb_text($rw, $src['name'], $entry['url'], $wp_id?get_permalink($wp_id):'');
                    $fb_id   = ZonAuto_Facebook_Publisher::publish($fb_text, $wp_id);
                    if ($fb_id) $stats['posted_fb']++;
                }

                if (!$wp_id && !$fb_id && $target !== 'wordpress' && $target !== 'facebook') {
                    ZonAuto_Database::mark_error($entry['url'],'publish_failed'); $stats['errors']++; continue;
                }
                ZonAuto_Database::mark_posted($entry['url'], $wp_id, $fb_id);
                $n++; if (!$test) sleep(2);
            }
        }
        $stats['duration_sec'] = round(microtime(true)-$t0, 2);
        ZonAuto_Database::log_run($stats);
        error_log('[ZonAuto] REWRITE selesai: '.json_encode($stats));
        return $stats;
    }

    /* ═══════════════════════════════════════════════════════
       RUN SUMMARY
    ═══════════════════════════════════════════════════════ */
    public static function run_summary(bool $test = false): array {
        // Cek apakah rangkuman diaktifkan
        if (!$test && !get_option('zonauto_summary_enabled', 1)) {
            error_log('[ZonAuto] Rangkuman dinonaktifkan di pengaturan.');
            return ['mode'=>'summary','sources_hit'=>0,'articles_new'=>0,'posted_wp'=>0,'posted_fb'=>0,'errors'=>0,'duration_sec'=>0];
        }
        $t0    = microtime(true);
        $stats = ['mode'=>'summary','sources_hit'=>0,'articles_new'=>0,'posted_wp'=>0,'posted_fb'=>0,'errors'=>0];
        $n     = $test ? 3 : (int)get_option('zonauto_summary_count', 5);
        $target = get_option('zonauto_publish_target', 'both');

        error_log('[ZonAuto] ▶ SUMMARY'.($test?' [TEST]':''));

        $all = ZonAuto_Database::get_sources(true);
        $regions = [];
        if (get_option('zonauto_summary_region_nasional',1)) $regions[] = 'nasional';
        if (get_option('zonauto_summary_region_sulut',1))    $regions[] = 'sulut';
        if ($test) $regions = array_slice($regions,0,1);

        foreach ($regions as $region) {
            $srcs = array_values(array_filter($all, fn($s) => $s['region']===$region));
            if (empty($srcs)) continue;

            $pool = self::collect_pool($srcs, $n, false);
            if (count($pool) < 2) { $pool = self::collect_pool($srcs, $n, true); }
            if (count($pool) < 2) { $stats['errors']++; continue; }

            $stats['sources_hit'] += count(array_unique(array_column($pool,'source_name')));
            foreach ($pool as $a) {
                if (!ZonAuto_Database::is_duplicate($a['url'])) {
                    ZonAuto_Database::mark_fetched($a['url'],$a['source_name'],$a['title'],'summary');
                    $stats['articles_new']++;
                }
            }

            $label = ($region==='sulut') ? 'Sulawesi Utara' : 'Nasional';
            $rw    = ZonAuto_AI_Rewriter::summarize($pool, $label);
            if (!$rw) { foreach($pool as $a) ZonAuto_Database::mark_error($a['url'],'ai_summary_failed'); $stats['errors']++; continue; }

            $img_url = '';
            foreach ($pool as $a) { if (!empty($a['image_url'])) { $img_url=$a['image_url']; break; } }

            $poster = ZonAuto_Image_Generator::create($rw['headline'], count($pool).' sumber '.$label, $img_url?:null);
            $rep    = array_merge($pool[0], ['image_url'=>$img_url,'poster_path'=>$poster,'wp_category'=>(int)get_option('zonauto_summary_category_'.$region,0)]);

            $wp_id = 0;
            if ($target !== 'facebook') {
                $wp_id = ZonAuto_WP_Publisher::publish($rw, $rep, 'summary');
                if ($wp_id) $stats['posted_wp']++;
            }
            $fb_id = '';
            if ($target !== 'wordpress') {
                $srcs_str = implode(', ', array_unique(array_column($pool,'source_name')));
                $fb_text  = ZonAuto_WP_Publisher::format_fb_text($rw, $srcs_str, '', $wp_id?get_permalink($wp_id):'');
                $fb_id    = ZonAuto_Facebook_Publisher::publish($fb_text, $wp_id);
                if ($fb_id) $stats['posted_fb']++;
            }
            foreach ($pool as $a) ZonAuto_Database::mark_posted($a['url'],$wp_id,$fb_id);
            error_log("[ZonAuto] ✅ Summary $region WP#{$wp_id}: {$rw['headline']}");
        }
        $stats['duration_sec'] = round(microtime(true)-$t0,2);
        ZonAuto_Database::log_run($stats);
        return $stats;
    }

    private static function collect_pool(array $srcs, int $n, bool $ignore_dup): array {
        $pool = [];
        foreach ($srcs as $src) {
            foreach (ZonAuto_RSS_Fetcher::fetch($src,5) as $e) {
                if (!$ignore_dup && ZonAuto_Database::is_duplicate($e['url'])) continue;
                if (empty($e['title'])) continue;
                $e['body'] = $e['excerpt'] ?: $e['title'];
                $pool[] = $e;
                if (count($pool) >= $n+2) break 2;
            }
        }
        return array_slice($pool,0,$n);
    }
}
