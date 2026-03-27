<?php defined('ABSPATH') || exit; ?>
<div class="wrap zonauto-wrap">
  <div class="zonauto-header"><h1>📋 Log Artikel</h1><span><?=count($articles)?> terbaru</span></div>
  <div class="zonauto-card">
    <div class="zon-filter">
      <button class="zon-filter-btn active" data-status="all">Semua</button>
      <button class="zon-filter-btn" data-status="posted">✅ Posted</button>
      <button class="zon-filter-btn" data-status="error">❌ Error</button>
      <button class="zon-filter-btn" data-status="fetched">🔄 Fetched</button>
    </div>
    <table class="wp-list-table widefat fixed striped">
      <thead><tr><th style="width:145px">Waktu</th><th>Judul Asli</th><th style="width:100px">Sumber</th><th style="width:65px">Mode</th><th style="width:65px">Status</th><th style="width:65px">WP</th><th style="width:40px">FB</th></tr></thead>
      <tbody>
      <?php foreach ($articles as $a):
        $sc=['posted'=>'green','error'=>'red','fetched'=>'blue'][$a['status']]??''; ?>
        <tr data-status="<?=esc_attr($a['status'])?>">
          <td style="font-size:11px"><?=esc_html($a['fetched_at'])?></td>
          <td>
            <strong><?=esc_html(wp_trim_words($a['original_title'],10))?></strong><br>
            <a href="<?=esc_url($a['source_url'])?>" target="_blank" style="font-size:10px"><?=esc_html(substr($a['source_url'],0,55))?>…</a>
            <?php if($a['error_msg']):?><br><span style="color:#c00;font-size:10px">⚠ <?=esc_html($a['error_msg'])?></span><?php endif;?>
          </td>
          <td><?=esc_html($a['source_name'])?></td>
          <td><span class="zbadge-mode <?=esc_attr($a['mode'])?>"><?=strtoupper($a['mode'])?></span></td>
          <td><span class="zpill <?=$sc?>"><?=esc_html($a['status'])?></span></td>
          <td><?=$a['wp_post_id']?'<a href="'.get_permalink($a['wp_post_id']).'" target="_blank">#'.$a['wp_post_id'].'</a>':'—'?></td>
          <td><?=$a['fb_post_id']?'✅':'—'?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
