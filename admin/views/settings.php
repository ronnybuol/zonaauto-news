<?php defined('ABSPATH') || exit;
$provider = get_option('zonauto_ai_provider', 'anthropic');
$target   = get_option('zonauto_publish_target', 'both');
$rw_type  = get_option('zonauto_rw_sched_type', 'interval_hours');
$sm_type  = get_option('zonauto_sm_sched_type', 'interval_hours');
?>
<div class="wrap zonauto-wrap">
  <div class="zonauto-header"><h1>⚙️ Pengaturan ZonAuto News</h1></div>

  <?php if (!empty($_GET['saved'])): ?>
    <div class="notice notice-success is-dismissible"><p>✅ Pengaturan berhasil disimpan.</p></div>
  <?php endif; ?>

  <form method="post" action="<?= admin_url('admin-post.php') ?>">
    <?php wp_nonce_field('zonauto_save_settings') ?>
    <input type="hidden" name="action" value="zonauto_save_settings">

    <!-- ══ 1. AI ENGINE ══════════════════════════════════════════ -->
    <div class="zonauto-card" style="border-left:4px solid #8E44AD">
      <h2>🤖 AI Engine</h2>
      <table class="form-table">
        <tr>
          <th>Provider AI</th>
          <td>
            <select name="zonauto_ai_provider" id="ai-provider">
              <option value="anthropic" <?= selected($provider,'anthropic',false) ?>>Claude by Anthropic</option>
              <option value="openai"    <?= selected($provider,'openai',false)    ?>>OpenAI (GPT)</option>
              <option value="gemini"    <?= selected($provider,'gemini',false)    ?>>Google Gemini</option>
            </select>
          </td>
        </tr>
      </table>

      <!-- Anthropic -->
      <div id="ai-anthropic" class="ai-block" <?= $provider !== 'anthropic' ? 'style="display:none"' : '' ?>>
        <table class="form-table">
          <tr>
            <th>Anthropic API Key</th>
            <td>
              <input type="password" name="zonauto_anthropic_key" class="large-text"
                     value="<?= esc_attr(get_option('zonauto_anthropic_key')) ?>" placeholder="sk-ant-api03-...">
              <p class="description">Dari <a href="https://console.anthropic.com" target="_blank">console.anthropic.com</a> → API Keys</p>
            </td>
          </tr>
          <tr>
            <th>Model Claude</th>
            <td>
              <select name="zonauto_anthropic_model">
                <?php foreach ($models['anthropic'] as $v => $l): ?>
                  <option value="<?= $v ?>" <?= selected(get_option('zonauto_anthropic_model','claude-sonnet-4-5'),$v,false) ?>><?= esc_html($l) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
        </table>
      </div>

      <!-- OpenAI -->
      <div id="ai-openai" class="ai-block" <?= $provider !== 'openai' ? 'style="display:none"' : '' ?>>
        <table class="form-table">
          <tr>
            <th>OpenAI API Key</th>
            <td>
              <input type="password" name="zonauto_openai_key" class="large-text"
                     value="<?= esc_attr(get_option('zonauto_openai_key')) ?>" placeholder="sk-...">
              <p class="description">Dari <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com</a></p>
            </td>
          </tr>
          <tr>
            <th>Model GPT</th>
            <td>
              <select name="zonauto_openai_model">
                <?php foreach ($models['openai'] as $v => $l): ?>
                  <option value="<?= $v ?>" <?= selected(get_option('zonauto_openai_model','gpt-4o'),$v,false) ?>><?= esc_html($l) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
        </table>
      </div>

      <!-- Gemini -->
      <div id="ai-gemini" class="ai-block" <?= $provider !== 'gemini' ? 'style="display:none"' : '' ?>>
        <table class="form-table">
          <tr>
            <th>Gemini API Key</th>
            <td>
              <input type="password" name="zonauto_gemini_key" class="large-text"
                     value="<?= esc_attr(get_option('zonauto_gemini_key')) ?>" placeholder="AIza...">
              <p class="description">Dari <a href="https://aistudio.google.com/app/apikey" target="_blank">Google AI Studio</a></p>
            </td>
          </tr>
          <tr>
            <th>Model Gemini</th>
            <td>
              <select name="zonauto_gemini_model">
                <?php foreach ($models['gemini'] as $v => $l): ?>
                  <option value="<?= $v ?>" <?= selected(get_option('zonauto_gemini_model','gemini-1.5-pro'),$v,false) ?>><?= esc_html($l) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
        </table>
      </div>
    </div>

    <!-- ══ 2. TUJUAN POSTING ═══════════════════════════════════════ -->
    <div class="zonauto-card" style="border-left:4px solid #1A5276">
      <h2>📤 Tujuan Posting</h2>
      <table class="form-table">
        <tr>
          <th>Posting ke</th>
          <td>
            <label style="margin-right:24px">
              <input type="radio" name="zonauto_publish_target" value="wordpress" <?= checked($target,'wordpress',false) ?>>
              🖥️ <strong>WordPress saja</strong>
            </label>
            <label style="margin-right:24px">
              <input type="radio" name="zonauto_publish_target" value="facebook"  <?= checked($target,'facebook',false) ?>>
              📘 <strong>Facebook saja</strong>
            </label>
            <label>
              <input type="radio" name="zonauto_publish_target" value="both" <?= checked($target,'both',false) ?>>
              🔄 <strong>Keduanya</strong> (WordPress + Facebook)
            </label>
          </td>
        </tr>
        <tr>
          <th>Status Post WordPress</th>
          <td>
            <select name="zonauto_post_status">
              <option value="publish" <?= selected(get_option('zonauto_post_status'),'publish',false) ?>>🟢 Langsung Publish</option>
              <option value="draft"   <?= selected(get_option('zonauto_post_status'),'draft',false)   ?>>🟡 Simpan sebagai Draft (review manual)</option>
            </select>
          </td>
        </tr>
        <tr>
          <th>Author Post</th>
          <td>
            <select name="zonauto_post_author">
              <?php foreach ($authors as $u): ?>
                <option value="<?= $u->ID ?>" <?= selected(get_option('zonauto_post_author'),$u->ID,false) ?>>
                  <?= esc_html($u->display_name) ?> (<?= $u->user_login ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <tr>
          <th>Kategori Default (Rewrite)</th>
          <td>
            <select name="zonauto_default_category">
              <option value="0">— Tanpa kategori —</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c->term_id ?>" <?= selected(get_option('zonauto_default_category'),$c->term_id,false) ?>><?= esc_html($c->name) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
      </table>
    </div>

    <!-- ══ 3. FACEBOOK ════════════════════════════════════════════ -->
    <div class="zonauto-card" style="border-left:4px solid #1877F2">
      <h2>📘 Facebook Page</h2>
      <table class="form-table">
        <tr>
          <th>Page Access Token</th>
          <td>
            <input type="password" name="zonauto_fb_token" class="large-text"
                   value="<?= esc_attr(get_option('zonauto_fb_token')) ?>" placeholder="EAABsbC0...">
            <p class="description">Long-lived Page Access Token dari Meta Developer Console</p>
          </td>
        </tr>
        <tr>
          <th>Facebook Page ID</th>
          <td>
            <input type="text" name="zonauto_fb_page_id" class="regular-text"
                   value="<?= esc_attr(get_option('zonauto_fb_page_id')) ?>" placeholder="123456789">
            <button type="button" id="btn-verify-fb" class="button" style="margin-left:8px">🔍 Verifikasi Token</button>
            <span id="fb-result" style="margin-left:8px;font-weight:600"></span>
          </td>
        </tr>
      </table>
    </div>

    <!-- ══ 4. JADWAL REWRITE ═══════════════════════════════════════ -->
    <div class="zonauto-card" style="border-left:4px solid #1E8449">
      <h2>✍️ Jadwal Rewrite</h2>
      <table class="form-table">
        <tr>
          <th>Tipe Jadwal</th>
          <td>
            <select name="zonauto_rw_sched_type" id="rw-sched">
              <option value="interval_hours" <?= selected($rw_type,'interval_hours',false) ?>>Setiap X jam</option>
              <option value="times_per_day"  <?= selected($rw_type,'times_per_day',false)  ?>>X kali per hari</option>
              <option value="every_x_days"   <?= selected($rw_type,'every_x_days',false)   ?>>Setiap X hari sekali</option>
            </select>
          </td>
        </tr>
        <tr id="rw-row-interval" <?= $rw_type !== 'interval_hours' ? 'style="display:none"' : '' ?>>
          <th>Interval (jam)</th>
          <td>
            <select name="zonauto_rw_interval_hours">
              <?php for ($h = 2; $h <= 12; $h++): ?>
                <option value="<?= $h ?>" <?= selected(get_option('zonauto_rw_interval_hours',2),$h,false) ?>>Setiap <?= $h ?> jam</option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr id="rw-row-times" <?= $rw_type !== 'times_per_day' ? 'style="display:none"' : '' ?>>
          <th>Frekuensi per hari</th>
          <td>
            <select name="zonauto_rw_times_per_day">
              <?php foreach ([1,2,3,4,6,8,12] as $n): ?>
                <option value="<?= $n ?>" <?= selected(get_option('zonauto_rw_times_per_day',6),$n,false) ?>><?= $n ?> kali/hari</option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <tr id="rw-row-days" <?= $rw_type !== 'every_x_days' ? 'style="display:none"' : '' ?>>
          <th>Setiap X hari</th>
          <td>
            <select name="zonauto_rw_every_x_days">
              <?php for ($d = 1; $d <= 7; $d++): ?>
                <option value="<?= $d ?>" <?= selected(get_option('zonauto_rw_every_x_days',1),$d,false) ?>>Setiap <?= $d ?> hari</option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr>
          <th>Maks artikel per sumber per run</th>
          <td>
            <input type="number" name="zonauto_max_per_source" min="1" max="10" style="width:70px"
                   value="<?= (int)get_option('zonauto_max_per_source',3) ?>">
            <p class="description">Rekomendasi: 2–3 agar tidak terlalu banyak</p>
          </td>
        </tr>
      </table>
    </div>

    <!-- ══ 5. JADWAL RANGKUMAN ════════════════════════════════════ -->
    <div class="zonauto-card" style="border-left:4px solid #F39C12">
      <h2>📋 Rangkuman Berita</h2>
      <table class="form-table">
        <tr>
          <th>Status Rangkuman</th>
          <td>
            <label>
              <input type="checkbox" name="zonauto_summary_enabled" value="1"
                     <?= checked(get_option('zonauto_summary_enabled', 1), 1, false) ?>>
              <strong>Aktifkan fitur Rangkuman Berita</strong>
            </label>
            <p class="description">Jika dinonaktifkan, jadwal rangkuman tetap terdaftar tapi tidak akan menghasilkan konten.</p>
          </td>
        </tr>
        <tr>
          <th>Tipe Jadwal</th>
          <td>
            <select name="zonauto_sm_sched_type" id="sm-sched">
              <option value="interval_hours" <?= selected($sm_type,'interval_hours',false) ?>>Setiap X jam</option>
              <option value="times_per_day"  <?= selected($sm_type,'times_per_day',false)  ?>>X kali per hari</option>
              <option value="every_x_days"   <?= selected($sm_type,'every_x_days',false)   ?>>Setiap X hari sekali</option>
            </select>
          </td>
        </tr>
        <tr id="sm-row-interval" <?= $sm_type !== 'interval_hours' ? 'style="display:none"' : '' ?>>
          <th>Interval (jam)</th>
          <td>
            <select name="zonauto_sm_interval_hours">
              <?php for ($h = 2; $h <= 12; $h++): ?>
                <option value="<?= $h ?>" <?= selected(get_option('zonauto_sm_interval_hours',4),$h,false) ?>>Setiap <?= $h ?> jam</option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr id="sm-row-times" <?= $sm_type !== 'times_per_day' ? 'style="display:none"' : '' ?>>
          <th>Frekuensi per hari</th>
          <td>
            <select name="zonauto_sm_times_per_day">
              <?php foreach ([1,2,3,4,6] as $n): ?>
                <option value="<?= $n ?>" <?= selected(get_option('zonauto_sm_times_per_day',4),$n,false) ?>><?= $n ?> kali/hari</option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <tr id="sm-row-days" <?= $sm_type !== 'every_x_days' ? 'style="display:none"' : '' ?>>
          <th>Setiap X hari</th>
          <td>
            <select name="zonauto_sm_every_x_days">
              <?php for ($d = 1; $d <= 7; $d++): ?>
                <option value="<?= $d ?>" <?= selected(get_option('zonauto_sm_every_x_days',1),$d,false) ?>>Setiap <?= $d ?> hari</option>
              <?php endfor; ?>
            </select>
          </td>
        </tr>
        <tr>
          <th>Berita per rangkuman</th>
          <td>
            <input type="number" name="zonauto_summary_count" min="2" max="15" style="width:70px"
                   value="<?= (int)get_option('zonauto_summary_count',5) ?>">
          </td>
        </tr>
        <tr>
          <th>Region rangkuman</th>
          <td>
            <label style="margin-right:20px">
              <input type="checkbox" name="zonauto_summary_region_nasional" value="1"
                     <?= checked(get_option('zonauto_summary_region_nasional',1),1,false) ?>>
              🇮🇩 Berita Nasional
            </label>
            <label>
              <input type="checkbox" name="zonauto_summary_region_sulut" value="1"
                     <?= checked(get_option('zonauto_summary_region_sulut',1),1,false) ?>>
              🌴 Berita Sulawesi Utara
            </label>
          </td>
        </tr>
        <tr>
          <th>Kategori Rangkuman Nasional</th>
          <td>
            <select name="zonauto_summary_category_nasional">
              <option value="0">— Default —</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c->term_id ?>" <?= selected(get_option('zonauto_summary_category_nasional',0),$c->term_id,false) ?>><?= esc_html($c->name) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <tr>
          <th>Kategori Rangkuman Sulut</th>
          <td>
            <select name="zonauto_summary_category_sulut">
              <option value="0">— Default —</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c->term_id ?>" <?= selected(get_option('zonauto_summary_category_sulut',0),$c->term_id,false) ?>><?= esc_html($c->name) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
      </table>
    </div>

    <!-- ══ 6. BRANDING & FEATURED IMAGE ═══════════════════════════ -->
    <div class="zonauto-card" style="border-left:4px solid #C0392B">
      <h2>🖼️ Branding & Featured Image</h2>
      <table class="form-table">
        <tr>
          <th>Byline</th>
          <td>
            <input type="text" name="zonauto_byline" class="regular-text"
                   value="<?= esc_attr(get_option('zonauto_byline','ZONAUTARA.com')) ?>">
            <p class="description">Muncul di awal setiap artikel: <strong>ZONAUTARA.com –</strong> Isi berita...</p>
          </td>
        </tr>
        <tr>
          <th>Label Strip Featured Image</th>
          <td>
            <input type="text" name="zonauto_image_label" class="regular-text"
                   value="<?= esc_attr(get_option('zonauto_image_label','BERITA TERKINI')) ?>">
            <p class="description">Teks di strip warna bawah featured image (default: BERITA TERKINI)</p>
          </td>
        </tr>
        <tr>
          <th>Warna Strip</th>
          <td>
            <input type="color" name="zonauto_image_label_color"
                   value="<?= esc_attr(get_option('zonauto_image_label_color','#C0392B')) ?>">
          </td>
        </tr>
      </table>
    </div>

    <!-- ══ 7. PROMPT EDITOR ════════════════════════════════════════ -->
    <div class="zonauto-card" style="border-left:4px solid #1A5276">
      <h2>✏️ Kustomisasi Prompt AI</h2>
      <p class="description">
        Kosongkan untuk menggunakan prompt default bawaan plugin.<br>
        <strong>Variabel tersedia untuk Rangkuman:</strong>
        <code>{{BYLINE}}</code> <code>{{REGION}}</code> <code>{{COUNT}}</code> <code>{{DATE}}</code><br>
        <strong>Variabel tersedia untuk Rewrite:</strong>
        <code>{{BYLINE}}</code>
      </p>
      <table class="form-table">
        <tr>
          <th><label for="prompt_rewrite">Prompt Rewrite</label></th>
          <td>
            <textarea id="prompt_rewrite" name="zonauto_prompt_rewrite"
                      class="large-text" rows="12"
                      placeholder="Kosongkan untuk pakai prompt default"
                      style="font-family:monospace;font-size:12px"><?= esc_textarea(get_option('zonauto_prompt_rewrite','')) ?></textarea>
            <p>
              <button type="button" class="button" id="btn-reset-rewrite">↩ Reset ke Default</button>
              <span id="reset-rewrite-msg" style="margin-left:8px;font-style:italic;color:green"></span>
            </p>
            <details style="margin-top:8px">
              <summary style="cursor:pointer;color:#1A5276;font-weight:600">Lihat prompt default ▾</summary>
              <pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:11px;white-space:pre-wrap;margin-top:8px;max-height:280px;overflow-y:auto"><?= esc_html(ZonAuto_AI_Rewriter::default_prompt_rewrite()) ?></pre>
            </details>
          </td>
        </tr>
        <tr>
          <th><label for="prompt_summary">Prompt Rangkuman</label></th>
          <td>
            <textarea id="prompt_summary" name="zonauto_prompt_summary"
                      class="large-text" rows="12"
                      placeholder="Kosongkan untuk pakai prompt default"
                      style="font-family:monospace;font-size:12px"><?= esc_textarea(get_option('zonauto_prompt_summary','')) ?></textarea>
            <p>
              <button type="button" class="button" id="btn-reset-summary">↩ Reset ke Default</button>
              <span id="reset-summary-msg" style="margin-left:8px;font-style:italic;color:green"></span>
            </p>
            <details style="margin-top:8px">
              <summary style="cursor:pointer;color:#1A5276;font-weight:600">Lihat prompt default ▾</summary>
              <pre style="background:#f4f4f4;padding:12px;border-radius:4px;font-size:11px;white-space:pre-wrap;margin-top:8px;max-height:280px;overflow-y:auto"><?= esc_html(ZonAuto_AI_Rewriter::default_prompt_summary()) ?></pre>
            </details>
          </td>
        </tr>
      </table>
    </div>

    <!-- ══ 8. DISCLAIMER ══════════════════════════════════════════ -->
    <div class="zonauto-card">
      <h2>⚠️ Disclaimer</h2>
      <table class="form-table">
        <tr>
          <th>Teks Disclaimer</th>
          <td>
            <textarea name="zonauto_disclaimer" class="large-text" rows="3"><?= esc_textarea(get_option('zonauto_disclaimer')) ?></textarea>
            <p class="description">Ditampilkan di akhir setiap artikel dengan latar belakang menonjol</p>
          </td>
        </tr>
        <tr>
          <th>Tampilan</th>
          <td>
            <label>Background: <input type="color" name="zonauto_disclaimer_bg" value="<?= esc_attr(get_option('zonauto_disclaimer_bg','#FFF8E1')) ?>"></label>
            &nbsp;&nbsp;
            <label>Border kiri: <input type="color" name="zonauto_disclaimer_border" value="<?= esc_attr(get_option('zonauto_disclaimer_border','#F9A825')) ?>"></label>
            <div id="disclaimer-preview" style="background:<?= get_option('zonauto_disclaimer_bg','#FFF8E1') ?>;border-left:5px solid <?= get_option('zonauto_disclaimer_border','#F9A825') ?>;padding:12px 16px;border-radius:4px;font-size:0.87em;color:#555;max-width:600px;margin-top:10px">
              <strong>⚠️ Disclaimer:</strong> <?= esc_html(get_option('zonauto_disclaimer')) ?>
            </div>
          </td>
        </tr>
      </table>
    </div>

    <p class="submit">
      <input type="submit" class="button button-primary button-large" value="💾 Simpan Semua Pengaturan">
    </p>
  </form>
</div>

<script>
(function(){
  var prov = document.getElementById('ai-provider');
  if(prov) prov.addEventListener('change', function(){
    ['anthropic','openai','gemini'].forEach(function(p){
      var el = document.getElementById('ai-'+p);
      if(el) el.style.display = (p===prov.value)?'':'none';
    });
  });

  function bindSched(prefix){
    var sel = document.getElementById(prefix+'-sched');
    if(!sel) return;
    sel.addEventListener('change', function(){
      ['interval','times','days'].forEach(function(t){
        var row = document.getElementById(prefix+'-row-'+t);
        if(row) row.style.display='none';
      });
      var map={'interval_hours':'interval','times_per_day':'times','every_x_days':'days'};
      var row = document.getElementById(prefix+'-row-'+(map[sel.value]||'interval'));
      if(row) row.style.display='';
    });
  }
  bindSched('rw'); bindSched('sm');
})();
</script>
