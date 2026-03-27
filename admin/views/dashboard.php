<?php defined('ABSPATH') || exit;
$provider = get_option('zonauto_ai_provider','anthropic');
$pnames   = ['anthropic'=>'Claude (Anthropic)','openai'=>'OpenAI GPT','gemini'=>'Google Gemini'];
$target   = get_option('zonauto_publish_target','both');
$tnames   = ['wordpress'=>'WordPress saja','facebook'=>'Facebook saja','both'=>'WordPress + Facebook'];
?>
<div class="wrap zonauto-wrap">
  <div class="zonauto-header">
    <div><h1>📰 ZonAuto News <span class="zonauto-version">v<?=ZONAUTO_VERSION?></span></h1></div>
    <div>
      <a href="<?=admin_url('admin.php?page=zonauto-settings')?>" class="button">⚙️ Pengaturan</a>
      <a href="<?=admin_url('admin.php?page=zonauto-sources')?>"  class="button">📡 Sumber Berita</a>
    </div>
  </div>
  <div class="zonauto-stat-grid">
    <div class="zonauto-stat-card">       <div class="si">📝</div><div class="sv"><?=$stats['total']?></div><div class="sl">Total Diproses</div></div>
    <div class="zonauto-stat-card green"> <div class="si">✅</div><div class="sv"><?=$stats['posted']?></div><div class="sl">Berhasil Posted</div></div>
    <div class="zonauto-stat-card blue">  <div class="si">🗓️</div><div class="sv"><?=$stats['today']?></div><div class="sl">Post Hari Ini</div></div>
    <div class="zonauto-stat-card red">   <div class="si">❌</div><div class="sv"><?=$stats['error']?></div><div class="sl">Error</div></div>
  </div>
  <div class="zonauto-two-col">
    <div class="zonauto-card">
      <h2>▶ Jalankan Sekarang</h2>
      <p class="description">Trigger manual — berjalan seperti jadwal otomatis.</p>
      <div class="zonauto-run-buttons">
        <button class="button button-primary zonauto-run-btn" data-mode="rewrite" data-test="0">✍️ Jalankan Rewrite<span class="zbadge">1 berita → 1 artikel</span></button>
        <button class="button zonauto-run-btn" data-mode="summary" data-test="0">📋 Jalankan Rangkuman<span class="zbadge">N berita → 1 post</span></button>
      </div>
      <div class="zonauto-testbox">
        <h3>🧪 Mode Uji Coba</h3>
        <p class="description">Berjalan langsung tanpa menunggu jadwal. Rewrite: 1 artikel. Rangkuman: 1 post dari 3 berita.</p>
        <div class="zonauto-run-buttons">
          <button class="button zonauto-run-btn zonauto-test-btn" data-mode="rewrite" data-test="1">🧪 Uji Rewrite</button>
          <button class="button zonauto-run-btn zonauto-test-btn" data-mode="summary" data-test="1">🧪 Uji Rangkuman</button>
        </div>
      </div>
      <div id="zon-status" class="zon-status hidden"></div>
      <div id="zon-spin" class="zon-spin hidden"><span class="spinner is-active"></span><span id="zon-spin-label">Memproses… mohon tunggu 1–5 menit</span></div>
    </div>
    <div class="zonauto-card">
      <h2>🕐 Status Sistem</h2>
      <table class="zon-info">
        <tr><td>AI Engine</td><td><strong><?=esc_html($pnames[$provider]??$provider)?></strong></td></tr>
        <tr><td>Tujuan Posting</td><td><strong><?=esc_html($tnames[$target]??$target)?></strong></td></tr>
        <tr><td>Status Post WP</td><td><?=get_option('zonauto_post_status','draft')==='publish'?'🟢 Publish':'🟡 Draft'?></td></tr>
        <tr><td>Sumber aktif</td><td><?=count(ZonAuto_Database::get_sources(true))?> sumber</td></tr>
        <tr><td>Rangkuman</td><td><?=get_option('zonauto_summary_enabled',1)?'🟢 Aktif':'⚫ Nonaktif'?></td></tr>
        <tr><td>Rewrite berikutnya</td><td><?=$next_rw?human_time_diff($next_rw).' lagi':'<span class="red">Tidak terjadwal</span>'?></td></tr>
        <tr><td>Rangkuman berikutnya</td><td><?=$next_sm?human_time_diff($next_sm).' lagi':'<span class="red">Tidak terjadwal</span>'?></td></tr>
        <tr><td>Region rangkuman</td><td><?=get_option('zonauto_summary_region_nasional',1)?'🇮🇩 Nasional ':''?><?=get_option('zonauto_summary_region_sulut',1)?'🌴 Sulut':''?></td></tr>
      </table>
    </div>
  </div>
  <div class="zonauto-card">
    <h2>📊 5 Run Terakhir</h2>
    <?php if (empty($runs)): ?><p class="description">Belum ada run. Klik tombol di atas untuk memulai.</p>
    <?php else: ?>
    <table class="wp-list-table widefat fixed striped">
      <thead><tr><th>Waktu</th><th>Mode</th><th>Sumber</th><th>Artikel</th><th>WP</th><th>FB</th><th>Error</th><th>Durasi</th></tr></thead>
      <tbody><?php foreach ($runs as $r): ?>
        <tr>
          <td style="font-size:12px"><?=esc_html($r['run_at'])?></td>
          <td><span class="zbadge-mode <?=$r['mode']?>"><?=strtoupper($r['mode'])?></span></td>
          <td><?=$r['sources_hit']?></td><td><?=$r['articles_new']?></td>
          <td><?=$r['posted_wp']?></td><td><?=$r['posted_fb']?></td>
          <td><?=$r['errors']?'<span class="red">'.$r['errors'].'</span>':'0'?></td>
          <td><?=$r['duration_sec']?>s</td>
        </tr>
      <?php endforeach; ?></tbody>
    </table>
    <?php endif; ?>
    <p><a href="<?=admin_url('admin.php?page=zonauto-log')?>">Lihat semua log →</a></p>
  </div>
</div>
