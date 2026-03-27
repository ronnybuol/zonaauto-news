<?php
defined('ABSPATH') || exit;

class ZonAuto_Default_Sources {

    public static function seed(): void {
        global $wpdb;
        $table = $wpdb->prefix . 'zonauto_sources';

        $sources = [
            // ── Nasional ─────────────────────────────────────────────
            ['name'=>'Antara – Top News',       'rss_url'=>'https://www.antaranews.com/rss/top-news',        'site_url'=>'https://www.antaranews.com',    'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Antara – Ekonomi',        'rss_url'=>'https://www.antaranews.com/rss/ekonomi',         'site_url'=>'https://www.antaranews.com',    'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Detik – Berita',          'rss_url'=>'https://news.detik.com/berita/rss',              'site_url'=>'https://news.detik.com',        'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Detik – Finance',         'rss_url'=>'https://finance.detik.com/rss',                 'site_url'=>'https://finance.detik.com',     'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Tempo – Nasional',        'rss_url'=>'https://rss.tempo.co/nasional',                 'site_url'=>'https://tempo.co',              'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Tempo – Bisnis',          'rss_url'=>'https://rss.tempo.co/bisnis',                   'site_url'=>'https://tempo.co',              'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'CNN Indonesia – Nasional','rss_url'=>'https://www.cnnindonesia.com/nasional/rss',      'site_url'=>'https://www.cnnindonesia.com',  'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'CNN Indonesia – Ekonomi', 'rss_url'=>'https://www.cnnindonesia.com/ekonomi/rss',       'site_url'=>'https://www.cnnindonesia.com',  'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'CNBC Indonesia – News',   'rss_url'=>'https://www.cnbcindonesia.com/news/rss',         'site_url'=>'https://www.cnbcindonesia.com', 'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'CNBC Indonesia – Market', 'rss_url'=>'https://www.cnbcindonesia.com/market/rss/',      'site_url'=>'https://www.cnbcindonesia.com', 'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Liputan 6',               'rss_url'=>'https://feed.liputan6.com/rss/news',             'site_url'=>'https://www.liputan6.com',      'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Republika Online',        'rss_url'=>'https://www.republika.co.id/rss',               'site_url'=>'https://www.republika.co.id',   'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Media Indonesia',         'rss_url'=>'https://mediaindonesia.com/feed',               'site_url'=>'https://mediaindonesia.com',    'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Kontan – Nasional',       'rss_url'=>'https://rss.kontan.co.id/news/nasional',        'site_url'=>'https://nasional.kontan.co.id', 'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Kontan – Keuangan',       'rss_url'=>'https://rss.kontan.co.id/news/keuangan',        'site_url'=>'https://keuangan.kontan.co.id', 'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Suara.com – News',        'rss_url'=>'https://www.suara.com/rss/news',                'site_url'=>'https://www.suara.com',         'region'=>'nasional','lang'=>'id','credibility'=>'sedang'],
            ['name'=>'Suara.com – Bisnis',      'rss_url'=>'https://www.suara.com/rss/bisnis',              'site_url'=>'https://www.suara.com',         'region'=>'nasional','lang'=>'id','credibility'=>'sedang'],
            ['name'=>'Kumparan',                'rss_url'=>'https://lapi.kumparan.com/v2.0/rss/',            'site_url'=>'https://kumparan.com',          'region'=>'nasional','lang'=>'id','credibility'=>'sedang'],
            ['name'=>'Tirto.id',                'rss_url'=>'https://tirto.id/sitemap/r/google-discover',    'site_url'=>'https://tirto.id',              'region'=>'nasional','lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Coconuts Jakarta',        'rss_url'=>'https://coconuts.co/jakarta/feed/',              'site_url'=>'https://coconuts.co/jakarta',   'region'=>'nasional','lang'=>'en','credibility'=>'sedang'],
            // ── Global ───────────────────────────────────────────────
            ['name'=>'Reuters',                 'rss_url'=>'https://feeds.reuters.com/reuters/topNews',      'site_url'=>'https://reuters.com',           'region'=>'global',  'lang'=>'en','credibility'=>'tinggi'],
            ['name'=>'BBC News',                'rss_url'=>'https://feeds.bbci.co.uk/news/rss.xml',          'site_url'=>'https://bbc.com/news',          'region'=>'global',  'lang'=>'en','credibility'=>'tinggi'],
            ['name'=>'Associated Press',        'rss_url'=>'https://feeds.apnews.com/rss/apf-topnews',       'site_url'=>'https://apnews.com',            'region'=>'global',  'lang'=>'en','credibility'=>'tinggi'],
            // ── Sulawesi Utara ────────────────────────────────────────
            ['name'=>'Tribun Manado',           'rss_url'=>'https://manado.tribunnews.com/rss',              'site_url'=>'https://manado.tribunnews.com', 'region'=>'sulut',   'lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'Manado Post',             'rss_url'=>'https://manadopost.jawapos.com/feed/',           'site_url'=>'https://manadopost.jawapos.com','region'=>'sulut',   'lang'=>'id','credibility'=>'tinggi'],
            ['name'=>'SulutKini',               'rss_url'=>'https://sulut.kini.co.id/feed/',                 'site_url'=>'https://sulut.kini.co.id',      'region'=>'sulut',   'lang'=>'id','credibility'=>'sedang'],
            ['name'=>'Berita Manado',           'rss_url'=>'https://beritamanado.com/feed/',                 'site_url'=>'https://beritamanado.com',      'region'=>'sulut',   'lang'=>'id','credibility'=>'sedang'],
            ['name'=>'Manado Today',            'rss_url'=>'https://manadotoday.com/feed/',                  'site_url'=>'https://manadotoday.com',       'region'=>'sulut',   'lang'=>'id','credibility'=>'sedang'],
            ['name'=>'Poros Manado',            'rss_url'=>'https://porosmanado.com/feed/',                  'site_url'=>'https://porosmanado.com',       'region'=>'sulut',   'lang'=>'id','credibility'=>'sedang'],
        ];

        foreach ($sources as $s) {
            $wpdb->insert($table, array_merge($s, ['is_active' => 1, 'wp_category' => 0]));
        }
    }
}
