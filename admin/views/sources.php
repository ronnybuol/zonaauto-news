<?php defined('ABSPATH') || exit;
$regions = ['sulut' => '🌴 Sulawesi Utara', 'nasional' => '🇮🇩 Nasional', 'global' => '🌍 Global'];
?>
<div class="wrap zonauto-wrap">
  <div class="zonauto-header">
    <h1>📡 Sumber Berita</h1>
    <a href="<?= admin_url('admin.php?page=zonauto-sources') ?>" class="button button-primary">+ Tambah Sumber</a>
  </div>

  <?php if (!empty($_GET['saved'])): ?>
    <div class="notice notice-success is-dismissible"><p>✅ Sumber berhasil disimpan.</p></div>
  <?php endif; ?>
  <?php if (!empty($_GET['deleted'])): ?>
    <div class="notice notice-success is-dismissible"><p>🗑️ Sumber berhasil dihapus.</p></div>
  <?php endif; ?>
  <?php if (!empty($error_msg)): ?>
    <div class="notice notice-error is-dismissible"><p>❌ <?= esc_html($error_msg) ?></p></div>
  <?php endif; ?>

  <!-- Form Tambah / Edit -->
  <div class="zonauto-card">
    <h2><?= $editing ? '✏️ Edit Sumber: ' . esc_html($editing['name']) : '➕ Tambah Sumber Baru' ?></h2>
    <form method="post" action="<?= admin_url('admin-post.php') ?>">
      <?php wp_nonce_field('zonauto_save_source') ?>
      <input type="hidden" name="action" value="zonauto_save_source">
      <?php if ($editing): ?>
        <input type="hidden" name="source_id" value="<?= (int)$editing['id'] ?>">
      <?php endif; ?>
      <table class="form-table">
        <tr>
          <th><label>Nama Media *</label></th>
          <td><input type="text" name="name" class="regular-text" required
               value="<?= esc_attr($editing['name'] ?? '') ?>" placeholder="Contoh: Tribun Manado"></td>
        </tr>
        <tr>
          <th><label>URL RSS Feed *</label></th>
          <td>
            <input type="url" name="rss_url" id="rss_url" class="large-text" required
                   value="<?= esc_attr($editing['rss_url'] ?? '') ?>" placeholder="https://media.com/feed/">
            <button type="button" id="btn-test-rss" class="button" style="margin-left:8px">🔍 Test RSS</button>
            <span id="rss-result" style="margin-left:8px;font-style:italic"></span>
          </td>
        </tr>
        <tr>
          <th><label>URL Website</label></th>
          <td><input type="url" name="site_url" class="large-text"
               value="<?= esc_attr($editing['site_url'] ?? '') ?>" placeholder="https://media.com"></td>
        </tr>
        <tr>
          <th><label>Region</label></th>
          <td>
            <select name="region">
              <?php foreach ($regions as $v => $l): ?>
                <option value="<?= $v ?>" <?= selected($editing['region'] ?? 'nasional', $v, false) ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
            <p class="description">Menentukan di rangkuman region mana artikel ini dimasukkan</p>
          </td>
        </tr>
        <tr>
          <th><label>Bahasa Konten</label></th>
          <td>
            <select name="lang">
              <option value="id" <?= selected($editing['lang'] ?? 'id', 'id', false) ?>>🇮🇩 Indonesia</option>
              <option value="en" <?= selected($editing['lang'] ?? 'id', 'en', false) ?>>🇬🇧 English (akan diterjemahkan AI)</option>
            </select>
          </td>
        </tr>
        <tr>
          <th><label>Kategori WordPress</label></th>
          <td>
            <select name="wp_category">
              <option value="0">— Gunakan kategori default global —</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c->term_id ?>" <?= selected($editing['wp_category'] ?? 0, $c->term_id, false) ?>><?= esc_html($c->name) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
        </tr>
        <tr>
          <th><label>Urutan Tampil</label></th>
          <td>
            <input type="number" name="sort_order" style="width:80px" value="<?= (int)($editing['sort_order'] ?? 0) ?>">
            <p class="description">Angka lebih kecil = tampil lebih atas. Contoh: 1, 2, 3...</p>
          </td>
        </tr>
      </table>
      <p class="submit">
        <button type="submit" class="button button-primary"><?= $editing ? '💾 Update Sumber' : '➕ Tambahkan Sumber' ?></button>
        <?php if ($editing): ?>
          <a href="<?= admin_url('admin.php?page=zonauto-sources') ?>" class="button">Batal</a>
        <?php endif; ?>
      </p>
    </form>
  </div>

  <!-- Daftar Sumber -->
  <div class="zonauto-card">
    <h2>📋 Semua Sumber (<?= count($sources) ?>)</h2>

    <?php if (empty($sources)): ?>
      <div style="text-align:center;padding:40px 20px;color:#888">
        <p style="font-size:2em">📡</p>
        <p><strong>Belum ada sumber berita.</strong></p>
        <p>Sumber default akan muncul setelah plugin diaktifkan ulang, atau tambahkan manual di atas.</p>
      </div>
    <?php else: ?>
      <div class="zon-filter">
        <button class="zon-filter-btn active" data-region="all">Semua (<?= count($sources) ?>)</button>
        <?php foreach ($regions as $v => $l):
          $cnt = count(array_filter($sources, fn($s) => $s['region'] === $v)); ?>
          <button class="zon-filter-btn" data-region="<?= $v ?>"><?= $l ?> (<?= $cnt ?>)</button>
        <?php endforeach; ?>
      </div>
      <table class="wp-list-table widefat fixed striped" id="sources-table">
        <thead>
          <tr>
            <th style="width:25px">#</th>
            <th>Nama & RSS</th>
            <th style="width:130px">Region</th>
            <th style="width:55px">Bahasa</th>
            <th style="width:120px">Kategori WP</th>
            <th style="width:75px">Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sources as $s): ?>
          <tr data-region="<?= esc_attr($s['region']) ?>">
            <td><?= $s['id'] ?></td>
            <td>
              <strong><?= esc_html($s['name']) ?></strong><br>
              <a href="<?= esc_url($s['rss_url']) ?>" target="_blank" style="font-size:11px">RSS ↗</a>
              <?php if ($s['site_url']): ?>
                · <a href="<?= esc_url($s['site_url']) ?>" target="_blank" style="font-size:11px">Web ↗</a>
              <?php endif; ?>
            </td>
            <td><?= $regions[$s['region']] ?? $s['region'] ?></td>
            <td><?= strtoupper($s['lang']) ?></td>
            <td><?= $s['wp_category'] ? get_cat_name($s['wp_category']) : '(default)' ?></td>
            <td><span class="zpill <?= $s['is_active'] ? 'green' : 'red' ?>"><?= $s['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td style="display:flex;gap:4px;flex-wrap:wrap">
              <a href="<?= admin_url('admin.php?page=zonauto-sources&edit=' . $s['id']) ?>" class="button button-small">✏️ Edit</a>
              <form method="post" action="<?= admin_url('admin-post.php') ?>" style="display:inline">
                <?php wp_nonce_field('zonauto_toggle_source') ?>
                <input type="hidden" name="action"    value="zonauto_toggle_source">
                <input type="hidden" name="source_id" value="<?= $s['id'] ?>">
                <input type="hidden" name="active"    value="<?= $s['is_active'] ? 0 : 1 ?>">
                <button type="submit" class="button button-small"><?= $s['is_active'] ? '⏸ Nonaktifkan' : '▶ Aktifkan' ?></button>
              </form>
              <form method="post" action="<?= admin_url('admin-post.php') ?>" style="display:inline"
                    onsubmit="return confirm('Hapus sumber <?= esc_js($s['name']) ?>?')">
                <?php wp_nonce_field('zonauto_delete_source') ?>
                <input type="hidden" name="action"    value="zonauto_delete_source">
                <input type="hidden" name="source_id" value="<?= $s['id'] ?>">
                <button type="submit" class="button button-small" style="color:#c00">🗑️ Hapus</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
